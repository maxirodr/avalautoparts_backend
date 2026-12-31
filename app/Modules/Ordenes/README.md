# Módulo `Ordenes`

**De qué se ocupa:** Consultas al buscador, órdenes de desarme, prioridades, rechazos con motivo y sus avisos.

**Sección del documento del sistema (v2.1):** 6.5

Arquitectura: `docs/arquitectura.md` §4, ADR-002 (límites del módulo) y ADR-003 (capas). Nombres: ADR-001.

## Estructura

| Carpeta | Qué va | Visibilidad |
|---|---|---|
| `Contracts/` | Interfaces chicas (una por capacidad) + DTOs de lectura `readonly`. Nunca modelos Eloquent. | **pública** |
| `Events/` | Eventos de dominio que publica el módulo. | **pública** |
| `Http/` | Controllers delgados, FormRequests, API Resources. Rutas en `Http/routes.php`: se montan solas bajo `/api/v1` con el grupo `api`; usar prefijo `ordenes/...`. | privada |
| `Application/` | Actions (un caso de uso por clase, `execute(DTO, Actor)`), DTOs, Queries (query objects). | privada |
| `Domain/` | Models, Enums, Value Objects, States, Strategies, Rules puras, excepciones, puertos. Sin `Illuminate\Http` ni facades. | privada |
| `Infrastructure/` | Implementaciones de Contracts y puertos, adapters externos, Repositories (solo si hacen falta), Listeners. | privada |
| `Database/` | `Migrations/` (se cargan solas), `Seeders/`, `Factories/` del módulo. Solo datos ficticios. | privada |
| `Providers/` | `OrdenesServiceProvider`: se descubre solo; bindings, listeners y scheduler del módulo. | privada |

Dependencias solo hacia adentro: `Http → Application → Domain`; `Infrastructure` implementa puertos de `Domain` / `Contracts`. Otro módulo solo importa `Contracts` y `Events` de este, nunca sus tablas. Lo verifican `tests/Architecture/*`.

Tests del módulo: `tests/Modules/Ordenes/{Unit,Feature}`, con nombres que digan la regla.

## Reglas del módulo

Fuente: documento del sistema §6.5 y §8; decisiones de arranque en `docs/dudas.md` DN-83 a DN-89, DN-96 a DN-99, DN-110 a DN-117 y DH-37 a DH-42.

- **Dos vías** (§6.5): la **consulta al buscador** (`ConsultaBuscador`, un hilo con fotos y tiempo de respuesta) y la **orden de desarme** (`OrdenDesarme`). La consulta termina cerrada por el vendedor o con el desarme pedido.
- **A quién le llega** (`Encaminamiento`, `Alcance`; DN-83): a la ubicación donde está el vehículo y a quien trabaja hoy ahí (la sucursal de su sesión), o solo a la persona a la que se dirigió. El área sale de la pieza (`ordenes.interior.piezas`: interior; el resto, exterior). Si en esa ubicación no se hace ese desarme, queda **esperando el auto**. Si el vehículo se mueve, las órdenes sin tomar y las consultas sin responder lo siguen (`SeguirAlVehiculo`). Fuera de su alcance, todo responde 404.
- **Estados** (`EstadoOrden`; DN-84): esperando autorización → pedida / esperando el auto → en desarme → lista, o rechazada. Cada cambio queda en `ordenes_desarme_historial`. Las etiquetas son configuración.
- **Una sola orden abierta por pieza**: lo garantiza la base (`uk_ordenes_abierta`). Repetir el pedido con el mismo `uuid` devuelve la misma orden.
- **No se vuelve a pedir la pieza con un ajuste esperando aprobación** (DN-97): mientras el rechazo de una orden la tenga en el control de faltantes esperando a un superior, el pedido responde 422 (`pieza_con_ajuste_pendiente`) y `pedido/opciones` la trae con `pedible` en false y su `motivo_no_pedible`. Lo dice Stock (`PiezaParaDesarmar::esperaAjusteDeStock()`); cuando el superior resuelve, deja de aplicar sola.
- **No se desarma** un Caso Complicado, un caso anulado ni un 08 (`ReglasDelPedido::bloqueo`). Una pieza con documentación de un trámite sin finalizar se pide igual y espera la autorización de quien autoriza excepciones del trámite (`DesarmeConTramiteSinFinalizar`, §6.3).
- **Cliente esperando** (`Prioridad`; DN-85): límite por vendedor (`ordenes.cliente_esperando.limite_por_vendedor`, 3). Pasarlo pide una autorización que no se puede desactivar; mientras tanto la orden sale como normal.
- **Lista**: Órdenes le dice a Stock que la pieza salió del vehículo (`Stock\Contracts\DesarmeDePiezas::desarmada`, DN-82) y avisa al vendedor. Marcarla de nuevo no hace nada.
- **Rechazo** (DN-86): motivo obligatorio; «otro» exige comentario. Si el motivo corrige el stock (rota, no está), la diferencia queda en el control de faltantes de Stock y el ajuste espera la aprobación de `stock.aprobar_ajuste` (`AjusteDeStockDelRechazo`, no se puede apagar: DN-96); lo registra y lo aplica Stock (`Stock\Contracts\AjusteDeStockPorRechazo`, que recibe el pedido de autorización para que el control de faltantes lleve hasta él, DN-99). El estado del ajuste se ve en el rechazo (`EstadoAjusteDeStock`).
- **La condición de entrega viaja con la pieza**: va en cada orden y en cada consulta que se muestra.
- **El buscador confirma la pieza sugerida desde la consulta** (§10; DH-38), con `stock.confirmar_pieza`.
- **Sin roles en el código**: cada ruta pide su casillero de la matriz (`OrdenesPermiso`). Depende de Stock, Predio, Casos, Tramites, Identidad y Avisos solo por sus `Contracts` y `Events`; ninguno depende de Órdenes.
- **Fotos**: `Application` no conoce `Illuminate\Http`; el request arma un `FotoSubida` y `FotosDeOrdenes` la guarda por el contrato de archivos.

- **Tablero** (E2-ORD-08; DH-40): el supervisor reasigna la orden trabada (`ReasignarOrdenAction`); la orden abierta pasados los minutos de `ordenes.demora.minutos_aviso` figura `demorada` y `ordenes:avisar-demoras` (cada diez minutos) le avisa una vez al vendedor.
- **La demora cuenta tiempo de trabajo** (DN-98): solo los minutos dentro de la franja `ordenes.demora.horario_desde` a `ordenes.demora.horario_hasta` (8:30 a 17:30 de arranque) de los días hábiles (`App\Shared\Calendario\CalendarioHabil`: lunes a viernes sin feriado). La cuenta es `Domain\Rules\JornadaDeTrabajo`, pura; `Demoras` le pasa los parámetros y el calendario, y si la franja está sin cargar o no abre antes de cerrar usa la de arranque. `pedida_at` no cambia: el tablero muestra el tiempo real.

- **Pedido de movimiento a las grúas** (E2-ORD-07; DN-110): la orden que queda «esperando el auto» genera sola el `PedidoMovimiento` (`PedidosDeMovimiento::sincronizar`, que corre en cada cambio de estado que entra o sale de esa espera). Uno abierto por vehículo y área de destino (`uk_pedidos_movimiento_abierto`). Lo toma quien tiene `ordenes.mover_vehiculo` y queda como responsable; se cierra solo cuando el vehículo llega a donde se hace ese desarme o cuando ya ninguna orden lo espera. La orden lo muestra en `movimiento`.
- **Aviso de stock existente** (E2-ORD-06; DN-111, DN-112): `AvisoDeStock` le pregunta a Stock (`Stock\Contracts\StockExistente`) si hay una igual o equivalente en un depósito. No bloquea: sin `seguir_igual` el pedido responde 422 `stock_existente`; con él, la orden queda con `aviso_stock_omitido` y la decisión va al registro de actividad como excepción. La tabla de códigos de equivalencia es de Stock (DN-113).
- **Más desarmados** (E2-ORD-12; DN-114, DN-115): `Contracts\VehiculosMasDesarmados` arma la lista con la cuenta de Stock (`Stock\Contracts\DesarmeDeVehiculos`), el vehículo, dónde está y sus órdenes abiertas. Solo lectura: decide quien supervisa.
- **Autorizaciones** (E2-IDE-01; DN-116): las tres del módulo van por el mecanismo común con la orden como sujeto. La orden trae `autorizaciones_pendientes` y quien tiene que resolver una la puede abrir mientras espera (`OrdenQueSeAutoriza`).
- **Palabras** (DN-117): cada estado y cada motivo viaja con su clave y con la palabra editable (`estado_etiqueta`, `motivo_etiqueta`, `ajuste_etiqueta`); `MotivoRechazo` y `EstadoAjusteDeStock` están en `estados()` del provider.

Publica por `Contracts`: `VehiculosMasDesarmados` (+ `VehiculoMasDesarmado`). Eventos nuevos: `PedidoMovimientoGenerado`, `PedidoMovimientoCerrado`.

- **Vehículo partido** (E2-STK-06; DN-120): la orden, la consulta y el pedido a las grúas llevan la parte (`estructura_id`) donde sigue puesta la pieza y van adonde está **esa** parte (`LugarDeLasPartes`). `SeguirAlVehiculo` los mantiene al día cuando la parte se mueve, se parte el vehículo o la pieza cambia de grupo. El pedido a las grúas es uno por vehículo, destino y parte.
- **Pantalla de logística** (E2-CAS-01; DN-132, DN-133, DH-62): Casos no conoce piezas ni órdenes, así que acá vive lo que esa pantalla suma. `GET ordenes/logistica/vehiculos?casos[]=…` (`LogisticaDeVehiculos`: cuánto le queda por desarmar, pedidos a las grúas con estado y responsable, envío al interior, si se decidió compactar) y `POST ordenes/logistica/vehiculos/{caso}/desarme-interior` (`MandarADesarmarAction`, permiso `casos.mandar_desarmar`). El envío (`envios_a_desarme`) sostiene el mismo pedido a las grúas que generan las órdenes, se cumple solo cuando el vehículo llega y deja de hacer falta si se lo marca para compactar. El front compone esa pantalla con `casos/logistica/*`, `ordenes/mas-desarmados` y `stock/compactaciones`.
- **Compactación** (E2-STK-05; DN-128): Órdenes implementa `Stock\Contracts\OrdenesDeLosVehiculos` (piezas pedidas y piezas con orden abierta), no deja pedir piezas de un vehículo marcado (`vehiculo_para_compactar`) y, cuando se lo llevan, cierra como rechazadas con su motivo las órdenes que quedaban sobre piezas puestas (`CerrarOrdenesDelCompactado`).

Evento nuevo: `VehiculoMandadoADesarmar`. Palabras editables nuevas: `EstadoEnvioADesarme`.
