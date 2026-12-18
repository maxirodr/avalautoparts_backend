# Historias — Vendedor

> El mostrador, desde la computadora.

**Fuente de los pasos:** Vendedor (pack, pág. 8), `avalautoparts/docs/entregas/2026-10-28-pack-flujo-por-usuario/generar.mjs` (v1.8). **Manda el documento v2.1** (`avalautoparts/docs/sdr/sdr-final.md`): el criterio de cada historia es la sección citada. Las marcadas *(del documento v2.1, sin paso en el pack)* son pasos que el pack no tenía; las *(negativa de permiso)* prueban lo que este rol **no** debe poder hacer —el runner entra con el usuario de este rol y espera el botón oculto **y** la API respondiendo prohibido—.

**Cómo se lee el permiso:** `modulo.accion` es el casillero propuesto para la matriz editable (§5.2). `¬ permiso` = el rol de arranque **no** lo tiene. "(lee)" en módulos = consume datos de ese módulo sin escribir en él.

## Índice

| Id | Historia | Entrega | Permiso | Origen |
|---|---|---|---|---|
| H-VEN-01 | Entra y ve "Mi día" | 1 | `stock.consultar` | pack |
| H-VEN-02 | Busca la pieza ("¿lo tenés?") | 1 | `stock.consultar` | pack |
| H-VEN-03 | Ve el precio sugerido en la consulta | 3 | `stock.ver_precios` | pack |
| H-VEN-04 | Descarga o comparte la foto de la pieza | 1 | `stock.consultar` | del documento v2.1, sin paso en el pack |
| H-VEN-05 | Ve las piezas equivalentes de otros modelos | 2 | `stock.consultar` | del documento v2.1, sin paso en el pack |
| H-VEN-06 | Manda la consulta al buscador | 2 | `ordenes.consultar` | pack |
| H-VEN-07 | Pide el desarme | 2 | `ordenes.crear` | pack |
| H-VEN-08 | Recibe el aviso de stock existente sin bloqueo | 2 | `ordenes.crear` | pack |
| H-VEN-09 | Marca "cliente esperando" dentro del límite | 2 | `ordenes.crear` | pack |
| H-VEN-10 | Sigue sus órdenes y recibe el "llegó" | 2 | `ordenes.ver_propias` | pack |
| H-VEN-11 | Pide a administración un trámite urgente | 1 | `tramites.pedir_urgente` | pack |
| H-VEN-12 | Deja anotada la consulta del cliente | 3 | `ventas.registrar_consulta` | pack |
| H-VEN-13 | Arma la venta y da de alta al cliente sin salir | 3 | `ventas.crear` | pack |
| H-VEN-14 | Pide la seña y la pieza queda reservada cuando la caja la cobra | 3 | `ventas.pedir_senia` | pack |
| H-VEN-15 | Seña una pieza a confirmar sin trabarse | 3 | `ventas.pedir_senia` | del documento v2.1, sin paso en el pack |
| H-VEN-16 | Deja un renglón sujeto a consulta | 3 | `ventas.crear` | del documento v2.1, sin paso en el pack |
| H-VEN-17 | Ve el aviso de otra gestión abierta con el mismo cliente | 3 | `ventas.crear` | del documento v2.1, sin paso en el pack |
| H-VEN-18 | Vende una pieza que está en otra sucursal | 3 | `ventas.crear` | del documento v2.1, sin paso en el pack |
| H-VEN-19 | La manda a cobrar y ve el estado del cobro | 3 | `ventas.crear` | pack |
| H-VEN-20 | Carga un reclamo y decide si entra | 3 | `posventa.reclamar` | pack |
| H-VEN-21 | Registra una devolución o un cambio sin reclamo previo | 3 | `posventa.reclamar` | del documento v2.1, sin paso en el pack |
| H-VEN-22 | ~~Vende un vehículo entero~~ — **movida a H-ADM-38** | — | — | — |
| H-VEN-23 | NO modifica la lista de precios | 3 | `¬ ventas.modificar_precios` | negativa de permiso |
| H-VEN-24 | NO pasa el límite de "cliente esperando" ni se sale de la política de seña sin autorización | 2 | `¬ ordenes.autorizar_prioridad · ¬ ventas.autorizar_senia` | negativa de permiso |
| H-VEN-25 | NO seña ni manda a desarmar con el trámite sin finalizar sin autorización | 2 | `¬ tramites.autorizar_excepcion` | negativa de permiso |
| H-VEN-26 | NO cobra ni emite comprobantes | 3 | `¬ facturacion.cobrar` | negativa de permiso |
| H-VEN-27 | Pide el precio de una pieza sin precio | 3 | `ventas.crear` | del documento v2.1, sin paso en el pack |
| H-VEN-28 | NO vende un vehículo entero | 3 | `¬ ventas.vehiculo_entero` | negativa de permiso |

## H-VEN-01 · Entra y ve "Mi día"

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero entrar y ver mis consultas al buscador esperando, mis órdenes, las señas por vencer y lo que llegó hoy a mi sucursal para saber a quién llamar y qué reclamar.
- **Pantalla:** C.0 · El inicio de cada rol
- **Botón / acción:** Entrar
- **Criterio de aceptación (§4 · C.0 · 6.6):** El inicio del vendedor muestra sus consultas al buscador esperando, sus órdenes (con las de cliente esperando), las señas por vencer y lo que llegó hoy a su sucursal.
- **Módulos que toca:** Identidad (lee), Ordenes (lee), Ventas (lee), Avisos (lee)
- **Entrega:** 1
- **Permiso que exige:** `stock.consultar`
- **Fuente:** pack Vendedor, "abre"

## H-VEN-02 · Busca la pieza ("¿lo tenés?")

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero buscar por pieza, RP, oblea, marca, modelo, año, versión, combustible o ubicación para contestar en segundos si está, dónde, en qué estado y con qué foto.
- **Pantalla:** C.4 · Consulta del mostrador
- **Botón / acción:** Buscar
- **Criterio de aceptación (§6.4 · 12.1):** Muestra las piezas en estantería de cada sucursal y las que siguen puestas en los vehículos, con su foto y si espera el trámite ("pendiente de habilitación"); se ve en tres grupos: sueltas, chasis y cabina.
- **Módulos que toca:** Stock, Tramites (lee)
- **Entrega:** 1
- **Permiso que exige:** `stock.consultar`
- **Fuente:** pack Vendedor paso 1 · D-307

## H-VEN-03 · Ve el precio sugerido en la consulta

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero ver el precio sugerido de cada pieza en la consulta para cotizar sin ir a otra pantalla.
- **Pantalla:** C.4 · Consulta del mostrador
- **Botón / acción:** Buscar
- **Criterio de aceptación (§6.4 · 11):** El precio sugerido aparece desde que la lista de precios está cargada (Entrega 3) y solo para quien tiene el permiso de ver precios.
- **Módulos que toca:** Stock, Ventas (lee)
- **Entrega:** 3
- **Permiso que exige:** `stock.ver_precios`
- **Fuente:** pack Vendedor paso 1

## H-VEN-04 · Descarga o comparte la foto de la pieza — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero descargar o compartir la foto de la pieza para mandársela al cliente por mis propios medios.
- **Pantalla:** C.4 · Ficha de la pieza
- **Botón / acción:** Descargar / compartir foto
- **Criterio de aceptación (§6.4):** Si la pieza tiene fotos propias, esas; si sigue puesta o no tiene, las del caso. El envío directo por WhatsApp queda fuera.
- **Módulos que toca:** Stock
- **Entrega:** 1
- **Permiso que exige:** `stock.consultar`
- **Fuente:** §6.4

## H-VEN-05 · Ve las piezas equivalentes de otros modelos — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero ver en la búsqueda las piezas equivalentes de otros modelos para ofrecer la que sirve igual.
- **Pantalla:** C.4 · Consulta del mostrador
- **Botón / acción:** Buscar (con equivalencias)
- **Criterio de aceptación (§6.5):** La misma pieza que sirve en varios modelos lleva el mismo código con su rango de años, y al buscar se muestran las equivalentes.
- **Módulos que toca:** Stock, Ordenes (lee)
- **Entrega:** 2
- **Permiso que exige:** `stock.consultar`
- **Fuente:** §6.5 · §11 Entrega 2

## H-VEN-06 · Manda la consulta al buscador

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero mandar la pieza a consultar al buscador desde la búsqueda para saber el estado real sin mandar a nadie a caminar.
- **Pantalla:** C.4 · Consulta del mostrador → C.5 · Consulta al buscador
- **Botón / acción:** Consultar al buscador
- **Criterio de aceptación (§6.5):** La consulta le llega al buscador que corresponde; con la respuesta y su foto, el vendedor pide el desarme o la da por cerrada.
- **Módulos que toca:** Ordenes, Avisos
- **Entrega:** 2
- **Permiso que exige:** `ordenes.consultar`
- **Fuente:** pack Vendedor paso 1

## H-VEN-07 · Pide el desarme

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero pedir el desarme con una nota para el desarmador para que la pieza salga sin elegir a quién mandarla.
- **Pantalla:** C.5 · Pedido de desarme
- **Botón / acción:** Pedir desarme
- **Criterio de aceptación (§6.5):** El sistema la encamina según dónde está el vehículo y qué pieza es; si el vehículo está donde no se desarma, sale solo el pedido de movimiento y la orden queda "esperando el auto".
- **Módulos que toca:** Ordenes, Casos (lee), Avisos
- **Entrega:** 2
- **Permiso que exige:** `ordenes.crear`
- **Fuente:** pack Vendedor paso 4

## H-VEN-08 · Recibe el aviso de stock existente sin bloqueo

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero que me avise si ya hay una igual en el depósito y me deje seguir para decidir yo, y que quede registrado.
- **Pantalla:** C.5 · Pedido de desarme
- **Botón / acción:** Seguir igual
- **Criterio de aceptación (§6.5):** El sistema avisa sin bloquear; la decisión queda registrada para las estadísticas.
- **Módulos que toca:** Ordenes, Stock (lee)
- **Entrega:** 2
- **Permiso que exige:** `ordenes.crear`
- **Fuente:** pack Vendedor paso 4

## H-VEN-09 · Marca "cliente esperando" dentro del límite

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero marcar la orden como urgente porque hay un cliente aguardando para que se priorice.
- **Pantalla:** C.5 · Pedido de desarme
- **Botón / acción:** Cliente esperando
- **Criterio de aceptación (§6.5):** Con un límite por vendedor configurable; pasarlo pide la autorización de un superior.
- **Módulos que toca:** Ordenes
- **Entrega:** 2
- **Permiso que exige:** `ordenes.crear`
- **Fuente:** pack Vendedor paso 4

## H-VEN-10 · Sigue sus órdenes y recibe el "llegó"

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero ver mis órdenes con hace cuánto está cada una y recibir el aviso cuando la pieza llega a la sucursal de retiro para reclamar a tiempo y llamar al cliente.
- **Pantalla:** C.5 · Tablero de órdenes · C.0 · Avisos del sistema
- **Botón / acción:** Ver mis órdenes
- **Criterio de aceptación (§6.5):** Cada vendedor ve las suyas; si una tarda demasiado le llega el aviso; al llegar a la sucursal de retiro le avisa, y si el trámite no la habilitó el aviso dice que falta cerrarlo.
- **Módulos que toca:** Ordenes, Avisos, Stock (lee)
- **Entrega:** 2
- **Permiso que exige:** `ordenes.ver_propias`
- **Fuente:** pack Vendedor paso 5

## H-VEN-11 · Pide a administración un trámite urgente

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero pedir desde el sistema que se finalice un trámite urgente para no pedirlo por teléfono.
- **Pantalla:** C.4 · Consulta del mostrador (pieza pendiente de habilitación)
- **Botón / acción:** Pedir trámite urgente
- **Criterio de aceptación (§6.3):** Administración recibe el pedido y le avisa cuando está.
- **Módulos que toca:** Tramites, Avisos
- **Entrega:** 1
- **Permiso que exige:** `tramites.pedir_urgente`
- **Fuente:** pack Vendedor "le pasa a"

## H-VEN-12 · Deja anotada la consulta del cliente

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero dejar la consulta como borrador desde la misma búsqueda, con la pieza y si quiero nombre y teléfono para cerrar la venta sobre ese borrador cuando el cliente vuelva.
- **Pantalla:** C.4 · Consulta del mostrador → C.6 · Nueva venta
- **Botón / acción:** Registrar consulta
- **Criterio de aceptación (§6.6):** No es obligatorio; se encuentra por la pieza o por el cliente; tiene su propio acceso desde el inicio y desde ventas; sobre el mismo borrador se cierra la venta, se pide el desarme o se consulta al buscador.
- **Módulos que toca:** Ventas, Stock (lee)
- **Entrega:** 3
- **Permiso que exige:** `ventas.registrar_consulta`
- **Fuente:** pack Vendedor paso 2

## H-VEN-13 · Arma la venta y da de alta al cliente sin salir

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero armar la venta con piezas con y sin documentación y dar de alta al cliente en el momento para no volver a cargar nada.
- **Pantalla:** C.6 · Nueva venta
- **Botón / acción:** Agregar pieza · Nuevo cliente
- **Criterio de aceptación (§6.6):** El sistema completa el RP y la oblea; avisa si el cliente ya existe; dos secciones (con y sin documentación) en la misma operación; la venta a medio armar se guarda y se puede imprimir como cotización simple.
- **Módulos que toca:** Ventas, Stock (lee)
- **Entrega:** 3
- **Permiso que exige:** `ventas.crear`
- **Fuente:** pack Vendedor paso 3

## H-VEN-14 · Pide la seña y la pieza queda reservada cuando la caja la cobra

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero pedir la seña según la política para que, cobrada por la caja, la pieza quede reservada a nombre del cliente y la orden salga marcada.
- **Pantalla:** C.6 · Seña y reserva
- **Botón / acción:** Pedir seña
- **Criterio de aceptación (§6.6):** La regla va por producto (por debajo del umbral se paga completo; por encima, seña fija o porcentaje). Mientras está solo pedida, el vendedor la ve "pedida" y la pieza no se reserva. La seña queda tomada cuando la caja la cobra: desde ahí corre la reserva de 15 días corridos, los demás vendedores la ven reservada con quién y desde cuándo, y la orden de desarme queda marcada como señada; con transferencia queda pendiente de acreditar hasta que administración la confirma.
- **Módulos que toca:** Ventas, Ordenes, Stock
- **Entrega:** 3
- **Permiso que exige:** `ventas.pedir_senia`
- **Fuente:** pack Vendedor paso 3 · §6.6 · D-104 · D-293 · dudas.md DN-16

## H-VEN-15 · Seña una pieza a confirmar sin trabarse — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero señar o mandar a desarmar una pieza sugerida para no frenar la venta mientras se confirma.
- **Pantalla:** C.6 · Seña y reserva
- **Botón / acción:** Pedir seña (pieza sugerida)
- **Criterio de aceptación (§6.6):** El sistema avisa que la pieza está a confirmar, deja a mano la consulta al buscador y registra quién siguió adelante. El único freno duro es el del trámite.
- **Módulos que toca:** Ventas, Ordenes, Stock (lee)
- **Entrega:** 3
- **Permiso que exige:** `ventas.pedir_senia`
- **Fuente:** §6.6

## H-VEN-16 · Deja un renglón sujeto a consulta — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero marcar un renglón a la espera de la consulta sin frenar el resto para mandar a facturar lo confirmado.
- **Pantalla:** C.6 · Nueva venta
- **Botón / acción:** Renglón sujeto a consulta
- **Criterio de aceptación (§6.6):** Las piezas confirmadas siguen su curso con facturación parcial; cuando el buscador contesta, el renglón se confirma con su precio o se da de baja sobre la misma venta.
- **Módulos que toca:** Ventas, Ordenes
- **Entrega:** 3
- **Permiso que exige:** `ventas.crear`
- **Fuente:** §6.6

## H-VEN-17 · Ve el aviso de otra gestión abierta con el mismo cliente — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero ver si otro vendedor ya tiene una gestión abierta con ese cliente para saber quién la tiene y desde cuándo, y seguir igual.
- **Pantalla:** C.6 · Nueva venta
- **Botón / acción:** Elegir cliente
- **Criterio de aceptación (§6.6):** Muestra quién la tiene y desde cuándo; la segunda gestión continúa y queda registrada. Reconoce por la ficha o, en una consulta suelta, por el teléfono si está cargado.
- **Módulos que toca:** Ventas
- **Entrega:** 3
- **Permiso que exige:** `ventas.crear`
- **Fuente:** §6.6

## H-VEN-18 · Vende una pieza que está en otra sucursal — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero elegir dónde retira el cliente al cerrar la venta para vender desde donde estoy aunque la pieza esté en otra sucursal.
- **Pantalla:** C.6 · Nueva venta
- **Botón / acción:** Elegir sucursal de retiro
- **Criterio de aceptación (§6.6):** Si es donde está la pieza, se entrega ahí; si es otra, viaja con el remito interno que el sistema genera solo y el vendedor ve cuándo llegó.
- **Módulos que toca:** Ventas, Stock
- **Entrega:** 3
- **Permiso que exige:** `ventas.crear`
- **Fuente:** §6.6

## H-VEN-19 · La manda a cobrar y ve el estado del cobro

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero enviar la venta a facturación y ver si la seña está pedida o cobrada y si la transferencia está pendiente de acreditar para no preguntar por teléfono.
- **Pantalla:** C.6 · Nueva venta
- **Botón / acción:** Enviar a facturación
- **Criterio de aceptación (§6.6):** Sobre su venta ve "pedida" o "cobrada por la caja"; la transferencia figura pendiente de acreditar hasta que administración la confirma: nunca se da por acreditada sola.
- **Módulos que toca:** Ventas, Facturacion (lee)
- **Entrega:** 3
- **Permiso que exige:** `ventas.crear`
- **Fuente:** pack Vendedor paso 6 · §6.6

## H-VEN-20 · Carga un reclamo y decide si entra

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero cargar el reclamo en el panel de reclamos, también cuando el cambio se resuelve en el mostrador para que quede el recorrido completo.
- **Pantalla:** C.8 · Garantías vigentes · Reclamo con su recorrido
- **Botón / acción:** Nuevo reclamo · Cambio en el momento
- **Criterio de aceptación (§6.8):** El vendedor decide si entra; el panel se usa para todos los casos, incluido el cambio en el mostrador, con nota de crédito por la que vuelve y factura por la nueva; distingue el resuelto en el momento del que espera pieza.
- **Módulos que toca:** Posventa, Facturacion (lee), Ordenes (lee)
- **Entrega:** 3
- **Permiso que exige:** `posventa.reclamar`
- **Fuente:** pack Vendedor paso 6 (corregido por §6.8 v2.1)

## H-VEN-21 · Registra una devolución o un cambio sin reclamo previo — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero cargar la devolución o el cambio con su motivo obligatorio para que el motivo quede registrado.
- **Pantalla:** C.8 · Reclamo con su recorrido
- **Botón / acción:** Devolución / cambio (motivo obligatorio)
- **Criterio de aceptación (§6.8):** Emite la nota de crédito y la factura de reemplazo si la hay; la pieza reingresa con su oblea y su historia. Por debajo de un importe configurable lo resuelve el vendedor; por encima lo aprueba un superior.
- **Módulos que toca:** Posventa, Facturacion (lee), Stock
- **Entrega:** 3
- **Permiso que exige:** `posventa.reclamar`
- **Fuente:** §6.8

## H-VEN-22 · ~~Vende un vehículo entero~~ — movida a H-ADM-38

- **Movida:** La venta del vehículo entero la arma Administración (lleva el circuito del 08 y su facturación aparte del desarmadero), con el permiso propio `ventas.vehiculo_entero`; el vendedor de mostrador no lo tiene de arranque (negativa en H-VEN-28). El id H-VEN-22 queda reservado y no se reutiliza; la historia vigente es H-ADM-38.
- **Fuente:** §6.1 · D-303 · dudas.md DH-04

## H-VEN-23 · NO modifica la lista de precios — *(negativa de permiso)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero consultar la lista sin poder modificarla para que los precios los cambie solo quien tiene ese permiso.
- **Pantalla:** C.6 · Lista de precios
- **Botón / acción:** Editar precio (no visible / prohibido)
- **Criterio de aceptación (§6.6 · C.6):** "Quién puede modificar precios se configura desde el panel de permisos: hoy ese permiso es del mando medio de Ventas"; el vendedor la consulta.
- **Módulos que toca:** Ventas, Identidad
- **Entrega:** 3
- **Permiso que exige:** `¬ ventas.modificar_precios`
- **Fuente:** pack Vendedor "para tener en cuenta"

## H-VEN-24 · NO pasa el límite de "cliente esperando" ni se sale de la política de seña sin autorización — *(negativa de permiso)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero que al pasar el límite o salirme de la política el pedido quede esperando la autorización para que la excepción la decida un superior.
- **Pantalla:** C.5 · Pedido de desarme · C.6 · Seña y reserva
- **Botón / acción:** Cliente esperando (sobre el límite) · Seña fuera de política
- **Criterio de aceptación (§6.5 · 6.6):** Pasar el límite y la seña fuera de política piden la autorización de un superior y quedan registradas; sin ella la orden no sale urgente y la seña no se aplica.
- **Módulos que toca:** Ordenes, Ventas
- **Entrega:** 2
- **Permiso que exige:** `¬ ordenes.autorizar_prioridad · ¬ ventas.autorizar_senia`
- **Fuente:** pack Vendedor "para tener en cuenta"

## H-VEN-25 · NO seña ni manda a desarmar con el trámite sin finalizar sin autorización — *(negativa de permiso)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero que esa operación quede esperando la aprobación del supervisor para no comprometer piezas que todavía no se pueden vender.
- **Pantalla:** C.5 · Pedido de desarme · C.6 · Seña y reserva
- **Botón / acción:** Pedir desarme / seña (pieza pendiente de habilitación)
- **Criterio de aceptación (§6.3):** "Señarla o mandarla a desarmar mientras el trámite no está finalizado pasa por la aprobación del supervisor."
- **Módulos que toca:** Ordenes, Ventas, Tramites (lee)
- **Entrega:** 2
- **Permiso que exige:** `¬ tramites.autorizar_excepcion`
- **Fuente:** pack Vendedor "para tener en cuenta"

## H-VEN-26 · NO cobra ni emite comprobantes — *(negativa de permiso)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero que no me aparezca Cobro y facturación para que cobre y facture la caja.
- **Pantalla:** C.7 · Cobro y facturación (URL directa)
- **Botón / acción:** —
- **Criterio de aceptación (§5.1 · 6.6):** El vendedor envía la venta a facturación para el cobro; Facturación cobra, factura y lleva la cuenta corriente.
- **Módulos que toca:** Facturacion, Identidad
- **Entrega:** 3
- **Permiso que exige:** `¬ facturacion.cobrar`
- **Fuente:** §5.1 · pack matriz

## H-VEN-27 · Pide el precio de una pieza sin precio — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero pedir desde la venta el precio de una pieza que no tiene precio en la lista, con modelo, versión y año para cotizarla sin llamar por teléfono y que quede cargada para la próxima.
- **Pantalla:** C.6 · Nueva venta (renglón sin precio)
- **Botón / acción:** Pedir precio
- **Criterio de aceptación (§6.6):** "El sistema ofrece el camino que hoy usan —consultar a quienes manejan la lista— y deja el precio cargado para la próxima." El pedido le llega a quien tiene el permiso de modificar precios; el vendedor no carga el precio y, cuando lo cargan, el renglón lo toma.
- **Módulos que toca:** Ventas, Avisos
- **Entrega:** 3
- **Permiso que exige:** `ventas.crear`
- **Fuente:** §6.6 · dudas.md DH-14

## H-VEN-28 · NO vende un vehículo entero — *(negativa de permiso)*

- **Rol:** Vendedor
- **Historia:** Como Vendedor quiero que no me aparezca la venta de un vehículo entero para que la arme Administración, que lleva ese circuito aparte.
- **Pantalla:** C.6 · Nueva venta · Circuito del 08 (URL directa)
- **Botón / acción:** Vender vehículo entero (no visible / prohibido)
- **Criterio de aceptación (§6.1 · 6.11 · 5.2):** La venta del vehículo entero exige su propio permiso, que de arranque tiene Administración y no el vendedor de mostrador: el botón no aparece y la API responde prohibido, aunque el vendedor sí pueda armar ventas de piezas.
- **Módulos que toca:** Ventas, Identidad
- **Entrega:** 3
- **Permiso que exige:** `¬ ventas.vehiculo_entero`
- **Fuente:** §5.2 · §6.11 · dudas.md DH-04
