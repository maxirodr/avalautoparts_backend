# Historias — Depósito y logística

> El depósito de autopartes y los choferes de grúa, desde el celular; y quien organiza los movimientos de vehículos, con su permiso.

**Fuente de los pasos:** Depósito y logística (pack, pág. 9), `avalautoparts/docs/entregas/2026-10-28-pack-flujo-por-usuario/generar.mjs` (v1.8). **Manda el documento v2.1** (`avalautoparts/docs/sdr/sdr-final.md`): el criterio de cada historia es la sección citada. Las marcadas *(del documento v2.1, sin paso en el pack)* son pasos que el pack no tenía; las *(negativa de permiso)* prueban lo que este rol **no** debe poder hacer —el runner entra con el usuario de este rol y espera el botón oculto **y** la API respondiendo prohibido—.

**Cómo se lee el permiso:** `modulo.accion` es el casillero propuesto para la matriz editable (§5.2). `¬ permiso` = el rol de arranque **no** lo tiene. "(lee)" en módulos = consume datos de ese módulo sin escribir en él.

## Índice

| Id | Historia | Entrega | Permiso | Origen |
|---|---|---|---|---|
| H-LOG-01 | Entra y ve lo que hay que recibir, ubicar y mover | 1 | `stock.deposito` | pack |
| H-LOG-02 | Recibe las piezas del predio, sueltas o por lote | 2 | `stock.deposito` | pack |
| H-LOG-03 | Pega la oblea cuando el trámite lo habilita | 2 | `stock.pegar_oblea` | pack |
| H-LOG-04 | Califica el estado y saca las fotos al stockear | 2 | `stock.deposito` | del documento v2.1, sin paso en el pack |
| H-LOG-05 | Da de alta una pieza sin documentación | 2 | `stock.deposito` | del documento v2.1, sin paso en el pack |
| H-LOG-06 | La ubica en la estantería | 2 | `stock.deposito` | pack |
| H-LOG-07 | Ubica las dos partes de un vehículo partido | 2 | `stock.deposito` | del documento v2.1, sin paso en el pack |
| H-LOG-08 | Lleva piezas a otra sucursal con el remito solo | 2 | `stock.mover` | pack |
| H-LOG-09 | Confirma en destino pieza por pieza | 2 | `stock.recibir_movimiento` | pack |
| H-LOG-10 | Registra un faltante | 2 | `stock.registrar_faltante` | pack |
| H-LOG-11 | Hace el traslado y deja el vehículo en un lugar libre | 1 | `predio.cambiar_ubicacion` | pack |
| H-LOG-12 | Atiende el pedido de movimiento que sale de una orden | 2 | `ordenes.mover_vehiculo` | pack |
| H-LOG-13 | Ve todo el movimiento de vehículos junto | 1 | `casos.logistica` | del documento v2.1, sin paso en el pack |
| H-LOG-14 | Decide desde logística qué vehículo se manda a desarmar | 2 | `casos.mandar_desarmar` | del documento v2.1, sin paso en el pack |
| H-LOG-15 | Compacta desde el patio con confirmación y motivo | 2 | `stock.compactar` | del documento v2.1, sin paso en el pack |
| H-LOG-16 | Marca un vehículo para compactar desde la lista de candidatos | 2 | `stock.compactar` | pack |
| H-LOG-17 | Libera el lugar cuando se llevan el vehículo | 2 | `predio.cambiar_ubicacion` | del documento v2.1, sin paso en el pack |
| H-LOG-18 | NO ve precios | 1 | `¬ stock.ver_precios` | negativa de permiso |
| H-LOG-19 | NO entra a la parte económica del caso | 1 | `¬ casos.pagos` | negativa de permiso |
| H-LOG-20 | NO compacta un vehículo con algo pendiente sin autorización | 2 | `¬ stock.autorizar_compactacion` | negativa de permiso |
| H-LOG-21 | Toma la conformidad al despachar | 3 | `posventa.conformidad` | del documento v2.1, sin paso en el pack |
| H-LOG-22 | Un chofer de grúa NO marca para compactar ni manda a desarmar | 2 | `¬ stock.compactar · ¬ casos.mandar_desarmar` | negativa de permiso |

## H-LOG-01 · Entra y ve lo que hay que recibir, ubicar y mover

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero entrar desde el celular y ver lo que hay que recibir, ubicar y mover para arrancar sin mensajes de WhatsApp.
- **Pantalla:** C.0 · Entrar desde el celular del predio → C.0 · El inicio de cada rol
- **Botón / acción:** Entrar
- **Criterio de aceptación (§4 · C.0):** Campos y botones grandes; el inicio se arma con lo que el rol hace todos los días.
- **Módulos que toca:** Identidad (lee), Avisos (lee), Stock (lee)
- **Entrega:** 1
- **Permiso que exige:** `stock.deposito`
- **Fuente:** pack Depósito, "abre" (propuesta)

## H-LOG-02 · Recibe las piezas del predio, sueltas o por lote

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero recibir las piezas sueltas de a una o el lote entero de un vehículo en la misma pantalla para que toda diferencia quede explicada.
- **Pantalla:** C.4 · Depósito: oblea y estantería
- **Botón / acción:** Recibir pieza · Recibir lote
- **Criterio de aceptación (§6.4 · 11 (Entrega 2)):** Dos maneras en la misma pantalla (sueltas del desarme de exterior, lote del desarme de interior); toda diferencia entre lo que bajó y lo que dice el sistema queda identificada, con motivo y quién la cargó.
- **Módulos que toca:** Stock, Ordenes (lee)
- **Entrega:** 2
- **Permiso que exige:** `stock.deposito`
- **Fuente:** pack Depósito paso 1

## H-LOG-03 · Pega la oblea cuando el trámite lo habilita

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero pegar y registrar la oblea que le corresponde a la pieza para que la pieza quede con su número del ente.
- **Pantalla:** C.4 · Depósito: oblea y estantería
- **Botón / acción:** Leer QR / código de barras · Pegar oblea
- **Criterio de aceptación (§6.4 · 6.3):** En la baja física, el juego que llega con la aprobación del ente; en IPV, las del stock propio. Una oblea queda atada a su pieza de por vida y no se reasigna.
- **Módulos que toca:** Stock, Tramites
- **Entrega:** 2
- **Permiso que exige:** `stock.pegar_oblea`
- **Fuente:** pack Depósito paso 2 · D-304

## H-LOG-04 · Califica el estado y saca las fotos al stockear — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero ponerle el estado a la pieza y hasta tres fotos al stockearla para que nadie tenga que ir a ver cómo está.
- **Pantalla:** C.4 · Depósito: oblea y estantería
- **Botón / acción:** Foto · Estado (muy bueno / bueno / regular / malo) · Observación
- **Criterio de aceptación (§6.4):** Hasta tres fotos, no exige más de una; escala simple de estado y observación; en los motores incluye girarlos.
- **Módulos que toca:** Stock
- **Entrega:** 2
- **Permiso que exige:** `stock.deposito`
- **Fuente:** §6.4

## H-LOG-05 · Da de alta una pieza sin documentación — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero dar de alta una pieza sin oblea eligiendo el vehículo y la pieza del catálogo para encontrarla y venderla por el RP.
- **Pantalla:** C.4 · Depósito: oblea y estantería
- **Botón / acción:** Alta de pieza (vehículo + catálogo + foto + ubicación)
- **Criterio de aceptación (§6.4):** Las dos poblaciones se dan de alta desde la misma pantalla; la sin documentación se identifica por el RP del vehículo del que salió.
- **Módulos que toca:** Stock
- **Entrega:** 2
- **Permiso que exige:** `stock.deposito`
- **Fuente:** §6.4

## H-LOG-06 · La ubica en la estantería

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero asignarle depósito y estante a la pieza para que cada pieza sepa dónde está.
- **Pantalla:** C.4 · Depósito: oblea y estantería
- **Botón / acción:** Ubicar
- **Criterio de aceptación (§6.4):** Cada pieza guarda depósito y estantería; la estantería con capacidad muestra sus lugares libres (sin capacidad cargada no limita); queda registrado quién hizo cada paso.
- **Módulos que toca:** Stock
- **Entrega:** 2
- **Permiso que exige:** `stock.deposito`
- **Fuente:** pack Depósito paso 3

## H-LOG-07 · Ubica las dos partes de un vehículo partido — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero darle su propia ubicación al chasis y a la cabina de un vehículo partido para encontrarlas aunque no se guarden juntas.
- **Pantalla:** C.4 · Depósito: oblea y estantería (a definir en la entrega)
- **Botón / acción:** Partir vehículo · Ubicar chasis · Ubicar cabina
- **Criterio de aceptación (§6.4):** Las dos partes conservan el mismo RP y cada una tiene su ubicación; la cabina (solo camionetas y camiones) conserva sus piezas una por una; el chasis ocupa un lugar del depósito y las piezas que le quedan puestas se mueven con él.
- **Módulos que toca:** Stock, Predio (lee)
- **Entrega:** 2
- **Permiso que exige:** `stock.deposito`
- **Fuente:** §6.4 · D-281 · D-288 · D-307

## H-LOG-08 · Lleva piezas a otra sucursal con el remito solo

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero mover piezas entre ubicaciones y que el remito interno se genere solo para controlar la camioneta contra la lista del sistema.
- **Pantalla:** C.4 · Movimiento entre sucursales
- **Botón / acción:** Despachar
- **Criterio de aceptación (§6.4):** El remito interno se genera automáticamente con RP, oblea si la tiene, estado y estante de origen; queda listo para el libro de actas.
- **Módulos que toca:** Stock, Libros (lee)
- **Entrega:** 2
- **Permiso que exige:** `stock.mover`
- **Fuente:** pack Depósito paso 4

## H-LOG-09 · Confirma en destino pieza por pieza

- **Rol:** Depósito y logística (quien recibe)
- **Historia:** Como Depósito y logística (quien recibe) quiero confirmar pieza por pieza lo que llegó para que lo que no llegó quede como diferencia.
- **Pantalla:** C.4 · Movimiento entre sucursales
- **Botón / acción:** Confirmar recepción
- **Criterio de aceptación (§6.4 · 6.5):** Lo que no llega queda como diferencia en el control de faltantes; al llegar a la sucursal de retiro, el vendedor que la pidió recibe el aviso.
- **Módulos que toca:** Stock, Avisos
- **Entrega:** 2
- **Permiso que exige:** `stock.recibir_movimiento`
- **Fuente:** pack Depósito paso 4

## H-LOG-10 · Registra un faltante

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero registrar la pieza que no está donde dice el sistema, con motivo y foto para corregir la ubicación o darla de baja.
- **Pantalla:** C.4 · Control de faltantes
- **Botón / acción:** Registrar faltante
- **Criterio de aceptación (§6.4):** Queda anotado con su motivo y quién lo cargó.
- **Módulos que toca:** Stock
- **Entrega:** 2
- **Permiso que exige:** `stock.registrar_faltante`
- **Fuente:** pack Depósito paso 1 · Supervisión paso 6

## H-LOG-11 · Hace el traslado y deja el vehículo en un lugar libre

- **Rol:** Depósito y logística (chofer de grúa)
- **Historia:** Como Depósito y logística (chofer de grúa) quiero hacer el traslado emitido por administración y registrar dónde lo dejo viendo los lugares libres para que la ubicación del vehículo esté siempre al día.
- **Pantalla:** C.3 · Cómo está ocupado el predio (vista celular) · C.0 · Avisos del sistema
- **Botón / acción:** Dejar vehículo en sector
- **Criterio de aceptación (§6.1 · 6.2):** Los choferes de grúa cambian la ubicación del vehículo; en el celular ven cuántos lugares libres hay en cada sector; el sector lleno no se puede elegir.
- **Módulos que toca:** Predio, Casos (lee)
- **Entrega:** 1
- **Permiso que exige:** `predio.cambiar_ubicacion`
- **Fuente:** pack Depósito paso 5 · §5.1 (los choferes de grúa cambian la ubicación)

## H-LOG-12 · Atiende el pedido de movimiento que sale de una orden

- **Rol:** Depósito y logística (chofer de grúa)
- **Historia:** Como Depósito y logística (chofer de grúa) quiero recibir el pedido de mover un auto que está donde no se desarma para llevarlo al desarme y destrabar la orden.
- **Pantalla:** C.0 · Avisos del sistema
- **Botón / acción:** Tomar pedido · Dejar en destino
- **Criterio de aceptación (§6.5):** La orden genera sola el pedido de movimiento con su estado y su responsable, y queda "esperando el auto" hasta que llega.
- **Módulos que toca:** Ordenes, Predio, Avisos
- **Entrega:** 2
- **Permiso que exige:** `ordenes.mover_vehiculo`
- **Fuente:** pack Depósito paso 5

## H-LOG-13 · Ve todo el movimiento de vehículos junto — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Depósito y logística (quien organiza los movimientos)
- **Historia:** Como Depósito y logística (quien organiza los movimientos) quiero ver en un solo lugar los traslados en curso, las bateas armadas y los pedidos a las grúas con su estado y su responsable para organizar los movimientos del día.
- **Pantalla:** Pantalla de logística de vehículos (§6.1, sin boceto)
- **Botón / acción:** Abrir logística
- **Criterio de aceptación (§6.1):** Reúne lo que ya está, sin agregar funciones: cada parte llega con su módulo. En la Entrega 1, traslados en curso y bateas; los pedidos a las grúas aparecen desde la Entrega 2 (con las órdenes). Cómo se agrupa se define en la entrega (§8). El acceso para transportistas de terceros y el GPS quedan fuera.
- **Módulos que toca:** Casos, Predio (lee), Ordenes (lee)
- **Entrega:** 1
- **Permiso que exige:** `casos.logistica`
- **Fuente:** §6.1 · §8 · §11 · D-289 · dudas.md DH-09

## H-LOG-14 · Decide desde logística qué vehículo se manda a desarmar — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Depósito y logística (quien organiza los movimientos, con ajuste puntual)
- **Historia:** Como Depósito y logística (quien organiza los movimientos, con ajuste puntual) quiero ver los vehículos con su ubicación, si están aptos, cuánto les queda por desarmar y los lugares libres, y mandar uno al desarme de interior para elegir con datos qué auto se desarma.
- **Pantalla:** Pantalla de logística de vehículos (§6.1, sin boceto)
- **Botón / acción:** Mandar a desarmar
- **Criterio de aceptación (§6.1 · 6.5):** Desde ahí lo manda al desarme de interior; si está donde no se desarma, sale solo el pedido de movimiento a las grúas.
- **Módulos que toca:** Casos, Ordenes, Predio (lee), Stock (lee)
- **Entrega:** 2
- **Permiso que exige:** `casos.mandar_desarmar`
- **Precondición del runner:** usuario de este rol **con ajuste puntual** `casos.mandar_desarmar` (§5.2); el rol de arranque completo no lo tiene.
- **Fuente:** §6.1 · D-079 · D-305 · dudas.md DH-08

## H-LOG-15 · Compacta desde el patio con confirmación y motivo — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Depósito y logística (quien organiza los movimientos, con ajuste puntual)
- **Historia:** Como Depósito y logística (quien organiza los movimientos, con ajuste puntual) quiero elegir "compactar" al lado de "desarmar" sobre el vehículo para no pasar por el desarme de interior cuando lo que queda no se justifica.
- **Pantalla:** Pantalla de logística de vehículos (§6.1) · C.4 · Compactación y chatarra
- **Botón / acción:** Compactar → "¿está seguro?" → motivo
- **Criterio de aceptación (§6.4):** Pide confirmación y motivo obligatorio, registrados con quién y cuándo; mismo control de lo señado y lo comprometido.
- **Módulos que toca:** Stock, Casos
- **Entrega:** 2
- **Permiso que exige:** `stock.compactar`
- **Precondición del runner:** usuario de este rol **con ajuste puntual** `stock.compactar` (§5.2); el rol de arranque completo no lo tiene.
- **Fuente:** §6.4 · D-079 · D-305 · D-308 · dudas.md DH-08

## H-LOG-16 · Marca un vehículo para compactar desde la lista de candidatos

- **Rol:** Depósito y logística (quien organiza los movimientos, con ajuste puntual)
- **Historia:** Como Depósito y logística (quien organiza los movimientos, con ajuste puntual) quiero entrar al detalle de un candidato y marcarlo listo para compactar para sacarlo de la lista de desarme.
- **Pantalla:** C.4 · Compactación y chatarra
- **Botón / acción:** Marcar listo para compactar
- **Criterio de aceptación (§6.4):** Muestra cuántas piezas se pidieron, vendieron, quedan en depósito y faltan; marcarlo no libera el lugar (recién cuando se lo llevan); al marcarlo llega el aviso a quien se encarga.
- **Módulos que toca:** Stock, Predio, Avisos
- **Entrega:** 2
- **Permiso que exige:** `stock.compactar`
- **Precondición del runner:** usuario de este rol **con ajuste puntual** `stock.compactar` (§5.2); el rol de arranque completo no lo tiene.
- **Fuente:** pack Depósito paso 6 · D-079 · D-305 · dudas.md DH-08

## H-LOG-17 · Libera el lugar cuando se llevan el vehículo — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero registrar que el vehículo salió del predio para que su zona y sector queden libres.
- **Pantalla:** C.3 · Cómo está ocupado el predio · C.4 · Compactación y chatarra
- **Botón / acción:** Registrar retiro
- **Criterio de aceptación (§6.1 · 6.4):** "Cuando un vehículo sale del predio, su zona y su sector quedan libres"; el marcado para compactar sigue ocupando hasta que se lo llevan.
- **Módulos que toca:** Predio, Stock
- **Entrega:** 2
- **Permiso que exige:** `predio.cambiar_ubicacion`
- **Fuente:** §6.1 · §6.4

## H-LOG-18 · NO ve precios — *(negativa de permiso)*

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero no ver precios en ninguna pantalla para trabajar solo con lo que necesito.
- **Pantalla:** C.4 · Ficha de la pieza · Consulta del mostrador · Depósito
- **Botón / acción:** —
- **Criterio de aceptación (§6.4):** "Ver los precios es un permiso: a quien no lo tenga —por ejemplo, el depósito— no le aparecen en las pantallas." Tampoco vienen en la respuesta de la API.
- **Módulos que toca:** Stock, Ventas, Identidad
- **Entrega:** 1
- **Permiso que exige:** `¬ stock.ver_precios`
- **Fuente:** §6.4 · C.4

## H-LOG-19 · NO entra a la parte económica del caso — *(negativa de permiso)*

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero no ver Pagos y gastos del caso para que la parte económica la vea solo Compras.
- **Pantalla:** C.1 · Pagos y gastos (URL directa)
- **Botón / acción:** —
- **Criterio de aceptación (§5.2):** "Compras lo ve solo Compras" (punto de partida de visibilidad entre áreas).
- **Módulos que toca:** Casos, Identidad
- **Entrega:** 1
- **Permiso que exige:** `¬ casos.pagos`
- **Fuente:** §5.2 · pack matriz

## H-LOG-20 · NO compacta un vehículo con algo pendiente sin autorización — *(negativa de permiso)*

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero que el sistema me muestre lo señado, comprometido, órdenes abiertas o trámite sin finalizar y pida autorización para no compactar algo que un cliente ya pagó.
- **Pantalla:** C.4 · Compactación y chatarra
- **Botón / acción:** Marcar para compactar (vehículo con pieza señada puesta)
- **Criterio de aceptación (§6.4):** Pide la autorización de un superior; lo ya guardado en el depósito no lo impide; solo se compacta un vehículo dado de baja.
- **Módulos que toca:** Stock, Ventas (lee), Ordenes (lee), Tramites (lee)
- **Entrega:** 2
- **Permiso que exige:** `¬ stock.autorizar_compactacion`
- **Fuente:** pack Depósito "para tener en cuenta"

## H-LOG-21 · Toma la conformidad al despachar — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Depósito y logística
- **Historia:** Como Depósito y logística quiero que quien recibe la pieza despachada firme en el celular, o adjuntar el remito firmado en papel para que la conformidad quede archivada con la operación aunque la pieza no se entregue en la caja.
- **Pantalla:** C.7 · Remito de entrega (desde el celular del depósito)
- **Botón / acción:** Firmar en pantalla · Adjuntar firmado
- **Criterio de aceptación (§6.8):** Cuando la pieza se despacha, la conformidad la toma quien la despacha (del cliente o del transportista); el trazo queda junto al comprobante con fecha y quién la tomó, o el papel escaneado. El momento exacto y qué se guarda junto al trazo se definen en la entrega (§8); de partida, al cerrar la entrega del remito y opcional frente al adjunto.
- **Módulos que toca:** Posventa, Stock (lee), Facturacion (lee)
- **Entrega:** 3
- **Permiso que exige:** `posventa.conformidad`
- **Fuente:** §6.8 · §8 · D-287 · P-168 · dudas.md DH-13

## H-LOG-22 · Un chofer de grúa NO marca para compactar ni manda a desarmar — *(negativa de permiso)*

- **Rol:** Depósito y logística (chofer de grúa, sin ajuste puntual)
- **Historia:** Como Depósito y logística (chofer de grúa, sin ajuste puntual) quiero que no me aparezcan "Compactar", "Marcar listo para compactar" ni "Mandar a desarmar" para que esa decisión quede en quien organiza los movimientos y en los mandos medios.
- **Pantalla:** Pantalla de logística de vehículos · C.4 · Compactación y chatarra (URL directa)
- **Botón / acción:** Compactar · Marcar listo para compactar · Mandar a desarmar (no visibles / prohibido)
- **Criterio de aceptación (§5.2 · 6.1 · 6.4):** "Quién puede marcarlo lo definen ustedes desde el panel de permisos": de arranque lo tienen supervisores y mandos medios y, por ajuste puntual, quien organiza los movimientos; el rol completo, que incluye a los choferes, no. Sin el ajuste: los botones no aparecen y la API responde prohibido.
- **Módulos que toca:** Stock, Casos, Identidad
- **Entrega:** 2
- **Permiso que exige:** `¬ stock.compactar · ¬ casos.mandar_desarmar`
- **Fuente:** §5.1 · §5.2 · §6.4 · D-078 · D-079 · D-305 · dudas.md DH-08
