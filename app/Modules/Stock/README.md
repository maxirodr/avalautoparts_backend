# Módulo `Stock`

**De qué se ocupa:** Piezas con y sin documentación, depósitos y estanterías, remitos internos, faltantes, compactación y el vehículo partido.

**Sección del documento del sistema (v2.1):** 6.4

Arquitectura: `docs/arquitectura.md` §4, ADR-002 (límites del módulo) y ADR-003 (capas). Nombres: ADR-001.

## Estructura

| Carpeta | Qué va | Visibilidad |
|---|---|---|
| `Contracts/` | Interfaces chicas (una por capacidad) + DTOs de lectura `readonly`. Nunca modelos Eloquent. | **pública** |
| `Events/` | Eventos de dominio que publica el módulo. | **pública** |
| `Http/` | Controllers delgados, FormRequests, API Resources. Rutas en `Http/routes.php`: se montan solas bajo `/api/v1` con el grupo `api`; usar prefijo `stock/...`. | privada |
| `Application/` | Actions (un caso de uso por clase, `execute(DTO, Actor)`), DTOs, Queries (query objects). | privada |
| `Domain/` | Models, Enums, Value Objects, States, Strategies, Rules puras, excepciones, puertos. Sin `Illuminate\Http` ni facades. | privada |
| `Infrastructure/` | Implementaciones de Contracts y puertos, adapters externos, Repositories (solo si hacen falta), Listeners. | privada |
| `Database/` | `Migrations/` (se cargan solas), `Seeders/`, `Factories/` del módulo. Solo datos ficticios. | privada |
| `Providers/` | `StockServiceProvider`: se descubre solo; bindings, listeners y scheduler del módulo. | privada |

Dependencias solo hacia adentro: `Http → Application → Domain`; `Infrastructure` implementa puertos de `Domain` / `Contracts`. Otro módulo solo importa `Contracts` y `Events` de este, nunca sus tablas. Lo verifican `tests/Architecture/*`.

Tests del módulo: `tests/Modules/Stock/{Unit,Feature}`, con nombres que digan la regla.

## Reglas del módulo

- **Una pieza sin documentación se identifica por el RP de su vehículo** (invariante 3), que se copia al darla de alta. La historia (`piezas_historial`) solo admite altas.
- **Las piezas nacen al recibir el vehículo** (§6.2): las que eligió administración entran como sugeridas; las que el receptor vio, confirmadas; las que faltan o llegaron rotas, descartadas con su motivo. Un 08 no carga nada.
- **Confirmar por tandas** (§10): solo cambia las sugeridas. Lo que otra persona ya revisó no se pisa.
- **Estanterías**: nombre único por depósito, capacidad opcional que informa y no limita.

### El depósito (Entrega 2, E2-STK-01/02/07)

- **Recibir → pegar la oblea → ubicar**, cada paso con quién lo hizo. Se recibe la suelta (desarmada con su orden) o el lote de un vehículo por RP; la que figuraba puesta queda desarmada y, si estaba a confirmar, confirmada (DN-78).
- **La oblea no se reasigna nunca** (D-304): se pega la que el ente le asignó a esa pieza (`Tramites\Contracts\PegadoDeObleas`); perdida → solo venta directa y fuera de la estantería (DM-17).
- **Alta de pieza** (misma pantalla para las dos poblaciones): lleva documentación si administración la pidió como recuperable para ese vehículo; si no, se identifica por el RP. La con documentación que el vehículo ya tiene no se carga otra vez (DN-90). Nace confirmada, recibida en ese depósito y con su estado.
- `Contracts\DesarmeDePiezas::desarmada()` es lo que llama Órdenes cuando la orden queda lista (DN-82).

### El vehículo partido (E2-STK-06, DN-106 a DN-109)

- **Un solo RP, dos partes con lugar propio** (`estructuras_vehiculo`): chasis y cabina. La cabina solo en camioneta y camión; un auto o un vehículo sin tipo queda solo con chasis. Partir dos veces no duplica (UK `(caso_id, tipo)`).
- **Se parte desde el depósito** (`stock.deposito`), con el vehículo recibido y ubicado en el predio. Las piezas tildadas quedan en la cabina, una por una; las demás puestas, en el chasis. El grupo se corrige pieza por pieza.
- **Tres grupos** (`VehiculoPartidoQuery`): sueltas (ya no están puestas), chasis y cabina. El grupo no se guarda: sale de `piezas.estructura_id`.
- **Cada parte se ubica aparte** (`UbicarEstructuraAction`, sobre `Predio\Contracts\UbicacionDeEstructuras`): en un sector del predio (cuenta para el tope) o en un lugar del depósito (estantería de tipo `sector_deposito`). La pieza puesta no tiene lugar propio: lo que queda en el chasis se mueve con él.
- `estado` de la parte (`guardada`, `compactada`, `vendida_como_corte`) queda listo para la compactación (E2-STK-05, sin construir).
- En el mostrador y la ficha, la pieza de una parte sale con `grupo` y `donde = estructura` («Chasis · Ruta · Lugar 3»). Después del deploy: `php artisan mostrador:reconstruir`.

### El remito interno (E2-STK-03)

- **Se arma sin número y lo toma al despacharse** (secuencia `remito_interno`, sin huecos, DN-79). El que se descarta o cuyo despacho falla no gasta número.
- **Una pieza no está en dos remitos abiertos** (en preparación o viajando). Solo sale del origen la que está ahí: en una estantería de ese lugar, o desarmada ahí.
- Al despachar, cada renglón guarda con qué salió (RP, oblea, estado, estante o zona del predio): no cambia aunque la pieza cambie después. Publica `RemitoInternoGenerado` (para el libro de actas, E3).
- **En destino se confirma pieza por pieza** y el remito entero de una vez (DN-92). Lo que llegó queda desarmado en el destino, por ubicar (`PiezaRecibidaEnDestino`, que escucha Órdenes para avisar al vendedor). **Lo que no llegó va al control de faltantes** y sigue «viajando» hasta que se resuelve.

### El control de faltantes (E2-STK-04)

- Lo registra quien lo encuentra, con motivo y foto si corresponde; queda dónde decía el sistema que estaba y quién lo cargó. No mueve la pieza. Una pieza, una diferencia abierta (DN-93). Publica `FaltanteRegistrado`.
- Lo resuelve supervisión: **corregir la ubicación**, **baja del stock** o **apareció**. Se aplica en el momento y deja su `ajustes_stock` con quién y cuándo (DN-80).
- **El ajuste que nace del rechazo de una orden no se resuelve acá**: espera la aprobación de un superior (lo hace cumplir también la base, `chk_ajustes_rechazo`). Lo arma Órdenes (E2-ORD-04) sobre `ajustes_stock` / `faltantes` con `OrigenFaltante::RechazoOrden` y `EstadoFaltante::EsperandoAprobacion`.
- **El control lleva hasta esa aprobación** (DN-99, boceto 44 «Aprobar el ajuste / Rechazarlo»): la diferencia guarda el pedido de autorización (`faltantes.autorizacion_uuid`) y `GET stock/faltantes` lo devuelve mientras espera, con `puede_resolver_ajuste` (tiene `stock.aprobar_ajuste` y no es quien lo pidió). Se resuelve en `identidad/autorizaciones/{uuid}/aprobar|rechazar`; acá no hay otra ruta.
- Registrar un faltante no manda aviso a supervisión (DN-93, DN-100).

### Lo que usa Órdenes (§6.5, DN-82 y DN-86)

Órdenes depende de Stock, nunca al revés. Cuatro contratos, implementados en `Infrastructure/Contracts`:

- `PiezasParaDesarmar`: lo que Órdenes necesita leer de una pieza para pedirla (situación, confirmación, documentación, RP) y si tiene un ajuste por rechazo esperando a un superior (`esperaAjusteDeStock()`: mientras tanto no se vuelve a pedir, DN-97).
- `DesarmeDePiezas::desarmada(pieza, orden)`: la pieza salió del vehículo al quedar lista la orden.
- `AjusteDeStockPorRechazo`: `pedir` deja en el control de faltantes la pieza que el desarmador encontró rota o que no estaba (origen `rechazo_orden`, «esperando aprobación»), con el uuid del pedido de autorización que la espera; `aplicar`, ya aprobado, la da de baja con su `ajustes_stock`, la autorización y la orden en la historia, y cierra la diferencia; `descartar` la cierra sin tocar la pieza. Cada paso es idempotente por orden.
- `ConfirmacionDePiezas::confirmarAlVerla(pieza)`: el buscador confirma una sugerida desde la consulta; solo cambia las sugeridas.

Para Importación: `RevisionDelBuscador::anotar()` pasa un renglón de la planilla del buscador a las piezas puestas del vehículo (E2-IMP-01, DN-105): confirma o descarta las sugeridas y deja en la historia de qué corrida salió.

### La consulta del mostrador (ADR-008)

`mostrador_piezas` es una copia para mostrar; ninguna regla se decide con ella. `ProyectarPiezaEnMostrador` rehace la fila entera desde la fuente, así que repetirla no cambia nada. Se dispara por eventos, después del commit y en la cola `proyecciones` (`ActualizarMostrador`). **Quien cambie algo que el mostrador muestra tiene que publicar un evento y sumarlo ahí.** Los remitos y los faltantes lo hacen con `PiezaMovida`.

- `php artisan mostrador:reconstruir`: rehace todo (después de importar).
- `php artisan mostrador:verificar`: cada noche; si corrige algo lo deja en el log, porque falta un evento.
- `php scripts/medir-mostrador.php`: carga 175.000 piezas inventadas y mide; local y fuera de la suite. El 21-dic-2026, con 440 búsquedas de a una y sin concurrencia: p95 541 ms; la peor, solo por año (564 ms, recorre toda la tabla). Falta medir en staging.

La oblea la dice Tramites (`Contracts\ObleasDePiezas`). La foto es la propia de la pieza (`fotos_pieza`, hasta tres) o, si no tiene, la primera de su vehículo.

## Equivalencias y lecturas para Órdenes (Línea F, E2-ORD-06 y E2-ORD-12)

- **Códigos de equivalencia** (§6.5; `docs/dudas.md` DN-113, DH-41): `codigos_equivalencia` (un código por pieza del catálogo) y `codigos_equivalencia_items` (modelos con su rango de años). La tabla arranca vacía y la arma el cliente con `stock.equivalencias`; la ve quien consulta el stock. `GET stock/mostrador/equivalentes` trae las piezas de otros modelos que le sirven igual al vehículo buscado.
- **`Contracts\StockExistente`** (DN-111): lo que ya está en un depósito, igual o equivalente a una pieza puesta. Lee la proyección del mostrador; es un aviso, no una regla.
- **`Contracts\DesarmeDeVehiculos`** (DN-114): la cuenta por vehículo de piezas puestas y de las que ya salieron, para la lista de los más desarmados. Una consulta agrupada sobre `piezas`; no guarda nada.

## La compactación (E2-STK-05; `docs/dudas.md` DN-122 a DN-131, DH-60, DH-61, DH-63)

- **Candidatos** (`CompactacionQuery`): los vehículos dados de baja (`Casos\Contracts\BajaRegistral`) que siguen parados en un predio o en el depósito; del partido, una fila por parte. Cada fila trae la cuenta de sus piezas (cargadas, pedidas, vendidas, en depósito, en el vehículo, faltantes) y lo que el sistema controla antes de dejar marcarlo.
- **Marcar no libera el lugar**: `MarcarParaCompactarAction` escribe en `compactaciones` y no toca la ubicación. El lugar se libera con `RegistrarRetiroParaCompactarAction`, que cierra la ubicación por `Predio\Contracts\RetiroDeVehiculos`; ahí lo que seguía puesto pasa a `compactada` (se va con el vehículo o con su parte).
- **Las reglas** (`Domain\Rules\CompactacionPermitida`): solo un vehículo dado de baja; trámite de piezas sin finalizar, piezas puestas señadas o comprometidas u órdenes abiertas → un solo pedido de autorización (`compactar_con_pendientes`, lo resuelve `stock.autorizar_compactacion`, no se desactiva); directo desde el patio o desde logística, o con piezas puestas → confirmación y motivo. La base guarda la foto del control y no admite la fila que las saltee.
- **El marcado sale de lo que se desarma**: `PiezaParaDesarmar::vaACompactarse()` le avisa a Órdenes que no se piden piezas nuevas, y no figura entre los más desarmados.
- **Aviso**: al quedar marcado le llega a quienes pueden registrar el retiro (`predio.cambiar_ubicacion`).
- La **constancia** es un documento del caso; el pase al histórico lo decide Casos. La **venta de chatarra** es de la Entrega 3 y cuelga de la fila de `compactaciones`.

Publica por `Contracts`: `OrdenesDeLosVehiculos` (puerto que implementa Órdenes), `SituacionDeVehiculos` (+ `SituacionDelVehiculo`, `ParteDelVehiculo`: partes del vehículo y si se decidió compactarlo, para la pantalla de logística). Eventos: `VehiculoMarcadoParaCompactar`, `VehiculoRetiradoParaCompactar`.
