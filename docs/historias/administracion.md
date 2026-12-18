# Historias — Administración

> La administración de los autos y Compras, desde la computadora de la oficina.

**Fuente de los pasos:** Administración (pack, pág. 5), `avalautoparts/docs/entregas/2026-10-28-pack-flujo-por-usuario/generar.mjs` (v1.8). **Manda el documento v2.1** (`avalautoparts/docs/sdr/sdr-final.md`): el criterio de cada historia es la sección citada. Las marcadas *(del documento v2.1, sin paso en el pack)* son pasos que el pack no tenía; las *(negativa de permiso)* prueban lo que este rol **no** debe poder hacer —el runner entra con el usuario de este rol y espera el botón oculto **y** la API respondiendo prohibido—.

**Cómo se lee el permiso:** `modulo.accion` es el casillero propuesto para la matriz editable (§5.2). `¬ permiso` = el rol de arranque **no** lo tiene. "(lee)" en módulos = consume datos de ese módulo sin escribir en él.

## Índice

| Id | Historia | Entrega | Permiso | Origen |
|---|---|---|---|---|
| H-ADM-01 | Entra y ve la bandeja de casos | 1 | `casos.ver` | pack |
| H-ADM-02 | Da de alta el caso y obtiene el RP | 1 | `casos.crear` | pack |
| H-ADM-03 | El alta a medio cargar no se pierde | 1 | `casos.crear` | del documento v2.1, sin paso en el pack |
| H-ADM-04 | Carga un caso 04C o 04CAM | 1 | `casos.crear` | del documento v2.1, sin paso en el pack |
| H-ADM-05 | Pide el traslado e imprime la orden | 1 | `casos.trasladar` | pack |
| H-ADM-06 | Arma una batea con el costo repartido | 1 | `casos.trasladar` | pack |
| H-ADM-07 | Sube los papeles del vehículo | 1 | `casos.documentos` | pack |
| H-ADM-08 | Registra la factura del proveedor y su pago | 1 | `casos.pagos` | pack |
| H-ADM-09 | Deja las fotos del vehículo en el formato del ente | 1 | `casos.editar` | del documento v2.1, sin paso en el pack |
| H-ADM-10 | Configura a quién le llega cada aviso de la compañía | 1 | `casos.companias` | del documento v2.1, sin paso en el pack |
| H-ADM-11 | Arma la lista de piezas y presenta el trámite | 1 | `tramites.gestionar` | pack |
| H-ADM-12 | No presenta sin el anexo firmado del ingeniero | 1 | `tramites.gestionar` | pack |
| H-ADM-13 | Exige el número grabado para recuperar la pieza | 1 | `tramites.gestionar` | del documento v2.1, sin paso en el pack |
| H-ADM-14 | Importa la planilla del ente | 1 | `tramites.importar` | pack |
| H-ADM-15 | Confirma el reenvío del trámite parado | 1 | `tramites.gestionar` | pack |
| H-ADM-16 | Lleva el stock de obleas por número | 1 | `tramites.obleas` | pack |
| H-ADM-17 | Da de baja una oblea perdida antes de asignar | 1 | `tramites.obleas` | del documento v2.1, sin paso en el pack |
| H-ADM-18 | Registra la aprobación del ente | 1 | `tramites.finalizar` | pack |
| H-ADM-19 | Sube el listado del día de bajas concluidas | 1 | `tramites.finalizar` | pack |
| H-ADM-20 | Contesta el pedido urgente del vendedor | 1 | `tramites.finalizar` | pack |
| H-ADM-21 | Completa un vehículo "por identificar" | 1 | `casos.crear` | pack |
| H-ADM-22 | Anula un caso | 1 | `casos.anular` | pack |
| H-ADM-23 | Administra el catálogo de piezas que se piden | 1 | `tramites.catalogo` | del documento v2.1, sin paso en el pack |
| H-ADM-24 | ~~Carga las planillas de hoy con la herramienta de importación~~ — **movida a H-SIS-15, H-SIS-16, H-SIS-17** | — | — | — |
| H-ADM-25 | Recibe el reclamo automático de facturas de compra | 1 | `casos.pagos` | del documento v2.1, sin paso en el pack |
| H-ADM-26 | Carga la constancia de compactación | 2 | `casos.documentos` | del documento v2.1, sin paso en el pack |
| H-ADM-27 | Da de alta un 08 con sus datos de entrada | 1 | `casos08.gestionar` | del documento v2.1, sin paso en el pack |
| H-ADM-28 | Sigue la espera y el camino corto o largo del 08 | 1 | `casos08.gestionar` | del documento v2.1, sin paso en el pack |
| H-ADM-29 | Registra los trámites impositivos y la denuncia de venta del 08 | 1 | `casos08.gestionar` | del documento v2.1, sin paso en el pack |
| H-ADM-30 | Sigue la exención de patentes del 08 | 1 | `casos08.gestionar` | del documento v2.1, sin paso en el pack |
| H-ADM-31 | Lleva estadía, flota, cuotas y multas del 08 | 1 | `casos08.gestionar` | del documento v2.1, sin paso en el pack |
| H-ADM-32 | Imprime los libros del ente | 3 | `libros.imprimir` | pack |
| H-ADM-33 | Sube el extracto y confirma las acreditaciones | 3 | `facturacion.conciliar` | del documento v2.1, sin paso en el pack |
| H-ADM-34 | Registra los gastos generales | 3 | `facturacion.gastos` | del documento v2.1, sin paso en el pack |
| H-ADM-35 | Da de alta otra razón social con sus puntos de venta | 3 | `facturacion.razones_sociales` | del documento v2.1, sin paso en el pack |
| H-ADM-36 | NO puede marcar ni levantar un Caso Complicado | 1 | `¬ casos.marcar_complicado · ¬ casos.levantar_complicado` | negativa de permiso |
| H-ADM-37 | NO puede tocar el panel de permisos | 1 | `¬ identidad.roles` | negativa de permiso |
| H-ADM-38 | Vende un vehículo entero | 3 | `ventas.vehiculo_entero` | del documento v2.1, sin paso en el pack |

## H-ADM-01 · Entra y ve la bandeja de casos

- **Rol:** Administración
- **Historia:** Como Administración quiero entrar con mi usuario y abrir directo la bandeja de casos para ver qué entró, en qué está cada trámite y cuál necesita algo.
- **Pantalla:** C.0 · Entrar → C.1 · Bandeja de casos
- **Botón / acción:** Entrar (usuario, contraseña y sucursal)
- **Criterio de aceptación (§4 · 5.2 · C.1):** La bandeja muestra qué entró, en qué está cada trámite y cuál necesita algo; administración filtra por estado todos los días.
- **Módulos que toca:** Identidad (lee), Casos, Avisos (lee)
- **Entrega:** 1
- **Permiso que exige:** `casos.ver`
- **Fuente:** pack Administración, "abre"

## H-ADM-02 · Da de alta el caso y obtiene el RP

- **Rol:** Administración
- **Historia:** Como Administración quiero cargar el vehículo, la compañía y el siniestro cuando llega la asignación de compra para que el caso tenga su RP y se sepa qué piezas se esperan.
- **Pantalla:** C.1 · Alta del caso y RP
- **Botón / acción:** Guardar el alta (el sistema propone el siguiente RP)
- **Criterio de aceptación (§6.1 · 6.2):** El RP es correlativo, único de por vida, sin reinicio por año ni por sucursal. Al dar de alta, administración elige las piezas recuperables y las no recuperables que igual conviene stockear.
- **Módulos que toca:** Casos, Tramites
- **Entrega:** 1
- **Permiso que exige:** `casos.crear`
- **Fuente:** pack Administración paso 1

## H-ADM-03 · El alta a medio cargar no se pierde — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero que el alta del caso se vaya guardando sola para retomarla desde lo último guardado si se corta la luz o la conexión.
- **Pantalla:** C.1 · Alta del caso y RP
- **Botón / acción:** (automático) volver a entrar y retomar el borrador
- **Criterio de aceptación (§4):** "Las cargas largas se van guardando solas —el alta del caso, la venta, la consulta de un cliente—: al volver a entrar se retoma desde lo último guardado."
- **Módulos que toca:** Casos
- **Entrega:** 1
- **Permiso que exige:** `casos.crear`
- **Fuente:** §4 · C.0 Mi cuenta

## H-ADM-04 · Carga un caso 04C o 04CAM — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero registrar el tipo de caso con sus formularios para que el 04CAM guarde sus dos formularios y el motor genere stock con su documento propio.
- **Pantalla:** C.1 · Alta del caso y RP / Ficha del caso
- **Botón / acción:** Elegir tipo de caso 04C / 04CAM y cargar los números de formulario
- **Criterio de aceptación (§6.1):** En un 04CAM son dos formularios 04 distintos (chasis y motor) y hay que poder saber cuál es cuál; al cargarlo, el motor genera stock con documentación propia. En el 04C el costo (con o sin) queda configurado por compañía.
- **Módulos que toca:** Casos, Tramites, Stock
- **Entrega:** 1
- **Permiso que exige:** `casos.crear`
- **Fuente:** §6.1 · D-303

## H-ADM-05 · Pide el traslado e imprime la orden

- **Rol:** Administración
- **Historia:** Como Administración quiero emitir e imprimir la orden de traslado con grúa propia o de un tercero para saber siempre dónde está el vehículo y desde cuándo.
- **Pantalla:** C.1 · Traslados
- **Botón / acción:** Emitir orden de traslado · Imprimir
- **Criterio de aceptación (§6.1):** Se registra grúa propia o de tercero, quién lo lleva, costo y comentario; el vehículo cambia de ubicación en cada tramo (origen → intermedio → Bahía Blanca).
- **Módulos que toca:** Casos, Avisos
- **Entrega:** 1
- **Permiso que exige:** `casos.trasladar`
- **Fuente:** pack Administración paso 2

## H-ADM-06 · Arma una batea con el costo repartido

- **Rol:** Administración
- **Historia:** Como Administración quiero elegir varios vehículos y moverlos juntos en un solo traslado para repartir el costo del camión y tener el contenido del remito para el talonario.
- **Pantalla:** C.1 · Traslados
- **Botón / acción:** Armar batea (seleccionar vehículos)
- **Criterio de aceptación (§6.1):** El traslado se registra una sola vez y el costo se reparte en partes iguales; el sistema prepara el contenido del remito (unidades, patentes, costo de cada una) y deja los datos para el COT. El remito electrónico queda fuera.
- **Módulos que toca:** Casos
- **Entrega:** 1
- **Permiso que exige:** `casos.trasladar`
- **Fuente:** pack Administración paso 2

## H-ADM-07 · Sube los papeles del vehículo

- **Rol:** Administración
- **Historia:** Como Administración quiero subir título, formulario, certificado de baja, planilla del ente y factura del proveedor para tenerlos a mano desde la ficha y ver cuáles faltan.
- **Pantalla:** C.1 · Documentos
- **Botón / acción:** Subir documento
- **Criterio de aceptación (§6.1):** Los documentos viven digitalizados en la ficha, cada uno con quién lo subió y cuándo, y el sistema muestra cuáles faltan.
- **Módulos que toca:** Casos
- **Entrega:** 1
- **Permiso que exige:** `casos.documentos`
- **Fuente:** pack Administración paso 3

## H-ADM-08 · Registra la factura del proveedor y su pago

- **Rol:** Administración (Compras)
- **Historia:** Como Administración (Compras) quiero cargar la factura del proveedor y su estado de pago, y pagar varias facturas con una orden de pago para ver qué vehículos están impagos o sin factura y armar el libro de compras.
- **Pantalla:** C.1 · Pagos y gastos
- **Botón / acción:** Cargar factura · Armar orden de pago
- **Criterio de aceptación (§6.1 · 12.7):** Estado de pago se adeuda / para pagar / pagado; una factura puede cubrir varios vehículos y un pago varias facturas (un solo comprobante, un solo aviso); el pago factura por factura sigue disponible.
- **Módulos que toca:** Casos
- **Entrega:** 1
- **Permiso que exige:** `casos.pagos`
- **Fuente:** pack Administración paso 3 · D-303

## H-ADM-09 · Deja las fotos del vehículo en el formato del ente — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero llevar las fotos del vehículo a 3×2 desde el sistema para no retocarlas por fuera antes de mandarlas al ente.
- **Pantalla:** C.1 · Ficha del caso
- **Botón / acción:** Recortar / centrar sobre fondo blanco
- **Criterio de aceptación (§6.1):** Sin tope de fotos; se llevan a 3×2 recortando o centrando sobre fondo blanco en el lado que falte, y se les baja el peso. Importa la proporción, no el tamaño.
- **Módulos que toca:** Casos
- **Entrega:** 1
- **Permiso que exige:** `casos.editar`
- **Fuente:** §6.1

## H-ADM-10 · Configura a quién le llega cada aviso de la compañía — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero definir por compañía a quién y qué avisos de avance se le mandan por correo para que cada tramitador reciba solo lo que pidió.
- **Pantalla:** C.1 · Ficha del caso (lista de compañías)
- **Botón / acción:** Configurar destinatarios por compañía
- **Criterio de aceptación (§6.1):** A quiénes les llega cada aviso se configura por compañía, con el mismo detalle que un permiso; queda registrado qué se avisó, a quién y cuándo.
- **Módulos que toca:** Casos, Avisos
- **Entrega:** 1
- **Permiso que exige:** `casos.companias`
- **Fuente:** §6.1

## H-ADM-11 · Arma la lista de piezas y presenta el trámite

- **Rol:** Administración
- **Historia:** Como Administración quiero armar la lista de piezas recuperables y presentar la baja (04D o IPV) para que el trámite no se postergue.
- **Pantalla:** C.2 · Bandeja del trámite
- **Botón / acción:** Armar lista · Presentar
- **Criterio de aceptación (§6.3):** La lista es declaración jurada: queda quién la armó y cuándo, se congela al presentar y trae los datos del pie del formulario. El sistema propone solo las piezas que corresponden al tipo de vehículo.
- **Módulos que toca:** Tramites
- **Entrega:** 1
- **Permiso que exige:** `tramites.gestionar`
- **Fuente:** pack Administración paso 4

## H-ADM-12 · No presenta sin el anexo firmado del ingeniero

- **Rol:** Administración
- **Historia:** Como Administración quiero que el sistema me avise si falta el anexo firmado antes de presentar para no perder las piezas estructurales que exigen el informe.
- **Pantalla:** C.2 · Bandeja del trámite
- **Botón / acción:** Presentar (con piezas con asterisco y sin anexo)
- **Criterio de aceptación (§6.3):** Se marcan primero las piezas que requieren informe, se emite el anexo, y recién con el anexo firmado se presenta; el informe y la constancia quedan guardados contra el caso.
- **Módulos que toca:** Tramites, Casos
- **Entrega:** 1
- **Permiso que exige:** `tramites.gestionar`
- **Fuente:** pack Administración "para tener en cuenta"

## H-ADM-13 · Exige el número grabado para recuperar la pieza — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero que no se pueda recuperar una pieza con número grabado sin ese número para que la pieza no quede anulada ante el ente.
- **Pantalla:** C.2 · Bandeja del trámite
- **Botón / acción:** Marcar motor semiarmado como recuperable
- **Criterio de aceptación (§6.3):** Si se quiere recuperar una pieza con número grabado (motor, chasis) el sistema no deja avanzar sin ese número, y lo toma de la ficha cuando ya está cargado.
- **Módulos que toca:** Tramites
- **Entrega:** 1
- **Permiso que exige:** `tramites.gestionar`
- **Fuente:** §6.3

## H-ADM-14 · Importa la planilla del ente

- **Rol:** Administración
- **Historia:** Como Administración quiero subir el PDF que devuelve el ente para que las piezas se carguen solas con sus obleas contra el RP.
- **Pantalla:** C.2 · Importación de la planilla del ente
- **Botón / acción:** Subir planilla
- **Criterio de aceptación (§6.3 · 11 (Entrega 1)):** Lee el PDF aunque venga en varias hojas, carga las piezas y valida que cada oblea sea la que el ente le asignó a esa pieza; acepta los formatos históricos, de 10 dígitos y nuevos.
- **Módulos que toca:** Tramites, Stock
- **Entrega:** 1
- **Permiso que exige:** `tramites.importar`
- **Fuente:** pack Administración paso 4

## H-ADM-15 · Confirma el reenvío del trámite parado

- **Rol:** Administración
- **Historia:** Como Administración quiero recibir el aviso cuando una baja física lleva más del plazo sin aprobarse y confirmar el reenvío para no reiterar a mano ni reenviar algo ya aprobado.
- **Pantalla:** C.2 · Bandeja del trámite
- **Botón / acción:** Confirmar reenvío (se puede reemplazar el archivo antes)
- **Criterio de aceptación (§6.3):** Pasado el plazo configurado (cinco días hábiles de partida) el sistema avisa y pide confirmar antes de reenviar; esos casos quedan juntos en una pantalla propia.
- **Módulos que toca:** Tramites, Avisos
- **Entrega:** 1
- **Permiso que exige:** `tramites.gestionar`
- **Fuente:** pack Administración paso 4

## H-ADM-16 · Lleva el stock de obleas por número

- **Rol:** Administración
- **Historia:** Como Administración quiero registrar las obleas compradas y llegadas y asignarlas a cada baja IPV para saber cuáles quedan, por número, y reponer a tiempo.
- **Pantalla:** C.2 · Stock de obleas
- **Botón / acción:** Registrar compra · Asignar a la baja
- **Criterio de aceptación (§6.3):** Se ven compradas, asignadas y el número de cada oblea disponible; el nivel de reposición se calcula solo (promedio de 3 meses × piezas por vehículo) y avisa cuando el saldo baja.
- **Módulos que toca:** Tramites, Avisos
- **Entrega:** 1
- **Permiso que exige:** `tramites.obleas`
- **Fuente:** pack Administración paso 4

## H-ADM-17 · Da de baja una oblea perdida antes de asignar — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero dar de baja del stock una oblea perdida o dañada para que quede el registro para la denuncia al ente.
- **Pantalla:** C.2 · Stock de obleas
- **Botón / acción:** Dar de baja oblea
- **Criterio de aceptación (§6.3):** Se da de baja del stock y queda el registro para la denuncia; no existen duplicados de obleas.
- **Módulos que toca:** Tramites
- **Entrega:** 1
- **Permiso que exige:** `tramites.obleas`
- **Fuente:** §6.3

## H-ADM-18 · Registra la aprobación del ente

- **Rol:** Administración
- **Historia:** Como Administración quiero registrar que el ente finalizó el trámite para que las piezas queden habilitadas para la venta.
- **Pantalla:** C.1 · Ficha del caso · C.2 · Bandeja del trámite
- **Botón / acción:** Registrar finalización (azul)
- **Criterio de aceptación (§6.3):** Desde que queda registrado, el sistema habilita las piezas, corta la espera y actualiza la bandeja; antes las piezas se ven con "pendiente de habilitación" pero no se facturan ni se entregan.
- **Módulos que toca:** Tramites, Stock, Avisos
- **Entrega:** 1
- **Permiso que exige:** `tramites.finalizar`
- **Fuente:** pack Administración paso 5

## H-ADM-19 · Sube el listado del día de bajas concluidas

- **Rol:** Administración
- **Historia:** Como Administración quiero subir el listado del día del ente en una sola operación para que las fechas de fin de trámite y la alarma de los 365 días queden cargadas solas.
- **Pantalla:** C.2 · Bandeja del trámite
- **Botón / acción:** Subir listado del día
- **Criterio de aceptación (§6.3):** Una sola operación por día; si no se pudiera obtener como listado, la fecha se carga caso por caso con la misma alarma. El sistema avisa antes de que venzan los 365 días; la anticipación es configurable y arranca con un primer aviso a los 90 días y un segundo a los 30 (§8).
- **Módulos que toca:** Tramites, Avisos
- **Entrega:** 1
- **Permiso que exige:** `tramites.finalizar`
- **Fuente:** pack Administración paso 5

## H-ADM-20 · Contesta el pedido urgente del vendedor

- **Rol:** Administración
- **Historia:** Como Administración quiero recibir el pedido de finalizar un trámite urgente y avisar cuando está para que el vendedor no lo pida por teléfono.
- **Pantalla:** C.0 · Avisos del sistema · C.2 · Bandeja del trámite
- **Botón / acción:** Marcar pedido urgente resuelto
- **Criterio de aceptación (§6.3):** Un vendedor pide desde el sistema que se finalice un trámite urgente y administración le avisa cuando está.
- **Módulos que toca:** Tramites, Avisos
- **Entrega:** 1
- **Permiso que exige:** `tramites.finalizar`
- **Fuente:** pack Administración "le llega de"

## H-ADM-21 · Completa un vehículo "por identificar"

- **Rol:** Administración
- **Historia:** Como Administración quiero completar el caso de un vehículo que llegó sin cargar para que ningún vehículo quede en el predio sin su caso.
- **Pantalla:** C.0 · Avisos del sistema → C.1 · Alta del caso y RP
- **Botón / acción:** Completar caso
- **Criterio de aceptación (§6.2):** El receptor lo registra como "por identificar" con aviso a administración para completarlo; queda señalado también para supervisión.
- **Módulos que toca:** Casos, Predio (lee), Avisos
- **Entrega:** 1
- **Permiso que exige:** `casos.crear`
- **Fuente:** pack Administración "le llega de"

## H-ADM-22 · Anula un caso

- **Rol:** Administración
- **Historia:** Como Administración quiero registrar un caso como anulado con su motivo para que salga de las listas de trabajo sin perder su historia.
- **Pantalla:** C.1 · Ficha del caso
- **Botón / acción:** Anular caso (motivo + autorización)
- **Criterio de aceptación (§6.1):** Se registra como anulado con su motivo y la autorización de quien corresponda, se le avisa a la compañía; el RP no se reutiliza y el caso queda con su historia, pago y factura a la vista.
- **Módulos que toca:** Casos, Avisos
- **Entrega:** 1
- **Permiso que exige:** `casos.anular`
- **Fuente:** pack Administración "para tener en cuenta"

## H-ADM-23 · Administra el catálogo de piezas que se piden — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero activar y desactivar piezas del catálogo con fecha para que el sistema proponga solo las que se piden sin perder lo ya estoqueado.
- **Pantalla:** C.2 · Bandeja del trámite (catálogo)
- **Botón / acción:** Activar / desactivar pieza
- **Criterio de aceptación (§6.3):** Desactivar rige de ahí en adelante: deja de proponerse para vehículos nuevos, pero lo ya estoqueado conserva su historia y se sigue vendiendo.
- **Módulos que toca:** Tramites, Stock (lee)
- **Entrega:** 1
- **Permiso que exige:** `tramites.catalogo`
- **Fuente:** §6.3

## H-ADM-24 · ~~Carga las planillas de hoy con la herramienta de importación~~ — movida a H-SIS-15, H-SIS-16, H-SIS-17

- **Movida:** La importación no va al rol Administración completo: la tiene el Administrador del sistema y se suma como ajuste puntual a la persona designada por Aval para migrar; además se partió en tres, una por planilla y entrega (posiciones E1, planilla del buscador E2, lista de precios E3). El id H-ADM-24 queda reservado y no se reutiliza; la historia vigente es H-SIS-15, H-SIS-16, H-SIS-17.
- **Fuente:** §10 · D-080 · dudas.md DH-01

## H-ADM-25 · Recibe el reclamo automático de facturas de compra — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración (Compras)
- **Historia:** Como Administración (Compras) quiero que el sistema reclame solo la factura que falta al proveedor para que el libro de compras no se desfase.
- **Pantalla:** C.1 · Pagos y gastos
- **Botón / acción:** Configurar a quién se reclama y a quién se avisa
- **Criterio de aceptación (§6.9 · 9 (sector compras)):** El sistema ve qué vehículos están sin factura cargada y reclama solo al proveedor; a quién se reclama y a quién se avisa lo configuran ustedes.
- **Módulos que toca:** Casos, Avisos
- **Entrega:** 1
- **Permiso que exige:** `casos.pagos`
- **Fuente:** §6.9 · D-303

## H-ADM-26 · Carga la constancia de compactación — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero cargar la constancia de compactación del vehículo para que el caso pase al histórico si no queda nada abierto.
- **Pantalla:** C.1 · Documentos
- **Botón / acción:** Subir constancia de compactación
- **Criterio de aceptación (§6.4):** La constancia es un documento más del caso. Al cargarse el caso pasa al histórico, salvo que quede algo abierto (impago, factura sin cargar, trámite sin finalizar): sigue a la vista hasta cerrarse. El orden entre la marca de compactar, la constancia y la venta de chatarra se define en la entrega (§8).
- **Módulos que toca:** Casos, Stock (lee)
- **Entrega:** 2
- **Permiso que exige:** `casos.documentos`
- **Fuente:** §5.1 · §6.1 · §6.4 · §8 · P-145

## H-ADM-27 · Da de alta un 08 con sus datos de entrada — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero cargar el 08 en la misma lista de casos con su radicación, tipo de gestión, si lleva factura y la deuda de patentes y multas para saber desde el inicio qué camino va a seguir.
- **Pantalla:** Circuito del 08 (§6.11, sin boceto) · C.1 · Bandeja de casos
- **Botón / acción:** Alta del caso tipo 08 (variante)
- **Criterio de aceptación (§6.1 · 6.11):** Se registra cuál de las tres variantes es (recupero de robo, pago por diferencia, pago por diferencia facturado); "lleva factura" y "ya está determinado" son dos datos distintos.
- **Módulos que toca:** Casos08, Casos
- **Entrega:** 1
- **Permiso que exige:** `casos08.gestionar`
- **Fuente:** §6.11 · D-303

## H-ADM-28 · Sigue la espera y el camino corto o largo del 08 — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero ver qué 08 están en espera, cuáles hay que transferir a nombre de la empresa y cerrar los del camino corto para no perder el plazo de la autofactura.
- **Pantalla:** Circuito del 08 (§6.11, sin boceto)
- **Botón / acción:** Registrar transferencia · factura / autofactura · cerrar camino corto
- **Criterio de aceptación (§6.11):** Cumplido el plazo configurado sin venta, el caso queda marcado para transferir y autofacturar; la lista muestra primero los pendientes de transferir; cada fecha lleva su comprobante adjunto.
- **Módulos que toca:** Casos08, Avisos
- **Entrega:** 1
- **Permiso que exige:** `casos08.gestionar`
- **Fuente:** §6.11

## H-ADM-29 · Registra los trámites impositivos y la denuncia de venta del 08 — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero registrar la baja o el cambio impositivo a la entrada y a la salida, y la denuncia de venta para que el vehículo salga del haber de la empresa con todo documentado.
- **Pantalla:** Circuito del 08 (§6.11, sin boceto)
- **Botón / acción:** Registrar trámite impositivo · denuncia de venta
- **Criterio de aceptación (§6.11):** Con la radicación anterior y la nueva el sistema sabe si es baja o cambio; a la salida solo baja o cambio (el alta del nuevo titular no es de la empresa). Lo sin hacer queda como pendiente.
- **Módulos que toca:** Casos08
- **Entrega:** 1
- **Permiso que exige:** `casos08.gestionar`
- **Fuente:** §6.11

## H-ADM-30 · Sigue la exención de patentes del 08 — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero registrar cada paso de la exención con el correo del ente y su control de impacto para saber qué está presentado sin resolver, qué falta solicitar y si la suma cierra.
- **Pantalla:** Circuito del 08 (§6.11, sin boceto)
- **Botón / acción:** Registrar paso de exención · control de cuotas
- **Criterio de aceptación (§6.11):** Solo para vehículos radicados en la provincia; avisa si el ente se pasa de la fecha estimada y cuando la suma del beneficio no cierra; se sigue hasta la resolución.
- **Módulos que toca:** Casos08, Avisos
- **Entrega:** 1
- **Permiso que exige:** `casos08.gestionar`
- **Fuente:** §6.11

## H-ADM-31 · Lleva estadía, flota, cuotas y multas del 08 — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero registrar cada cuota de patente y cada multa mientras el vehículo está a nombre de la empresa para no pagar con recargo y saber quién paga.
- **Pantalla:** Circuito del 08 (§6.11, sin boceto)
- **Botón / acción:** Registrar cuota / multa / comprobante de pago · entrada y salida de flota
- **Criterio de aceptación (§6.11):** Cada cuota pendiente o pagada (la da por pagada el comprobante); avisa el vencimiento; si el vehículo ya se vendió va a la cuenta corriente del cliente, si no lo absorbe la empresa; se corta solo cuando deja de estar a su nombre.
- **Módulos que toca:** Casos08, Facturacion, Avisos
- **Entrega:** 1
- **Permiso que exige:** `casos08.gestionar`
- **Fuente:** §6.11

## H-ADM-32 · Imprime los libros del ente

- **Rol:** Administración
- **Historia:** Como Administración quiero elegir el período y sacar ventas, remitos internos y compras para pegarlos en el libro de actas sin armarlos a mano.
- **Pantalla:** C.9 · Los tres libros, listos para imprimir
- **Botón / acción:** Elegir período · Exportar a Excel · Imprimir
- **Criterio de aceptación (§6.9):** Con las columnas exactas de los libros actuales; se exporta a Excel de verdad y se imprime paginado; se puede ver por una razón social o todas juntas.
- **Módulos que toca:** Libros, Facturacion (lee), Stock (lee), Casos (lee)
- **Entrega:** 3
- **Permiso que exige:** `libros.imprimir`
- **Fuente:** pack Administración paso 6

## H-ADM-33 · Sube el extracto y confirma las acreditaciones — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero subir el extracto, revisar lo que el sistema cruzó y asignar a mano lo que no reconoció para saber qué transferencia corresponde a cada venta.
- **Pantalla:** Conciliación (§6.7, sin boceto)
- **Botón / acción:** Subir extracto · Asignar · Confirmar acreditación
- **Criterio de aceptación (§6.7):** El sistema cruza por importe y nombre, o CUIT/documento; lo no reconocido queda en pendientes de asignar. Una acreditación nunca se da por buena sola: la confirma administración.
- **Módulos que toca:** Facturacion, Ventas (lee)
- **Entrega:** 3
- **Permiso que exige:** `facturacion.conciliar`
- **Fuente:** §6.7 · D-297 · D-303 · minuta 15/16-sep

## H-ADM-34 · Registra los gastos generales — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero registrar un gasto general con fecha, concepto, importe, medio de pago y comprobante para exportarlo con el resto.
- **Pantalla:** Gastos (§6.7, sin boceto)
- **Botón / acción:** Nuevo gasto
- **Criterio de aceptación (§6.7):** Concepto tomado de una lista que arma la empresa; se exporta con el resto. No hay plan de cuentas ni imputación contable.
- **Módulos que toca:** Facturacion
- **Entrega:** 3
- **Permiso que exige:** `facturacion.gastos`
- **Fuente:** §5.1 (Administración cubre Compras) · §6.7 · D-298 ("modulo para compras") · D-303

## H-ADM-35 · Da de alta otra razón social con sus puntos de venta — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero dar de alta una razón social emisora con sus datos fiscales, certificado y puntos de venta para facturar por la sociedad nueva sin rehacer nada.
- **Pantalla:** Razones sociales (§6.7, sin boceto)
- **Botón / acción:** Nueva razón social · Nuevo punto de venta
- **Criterio de aceptación (§6.7):** Cada comprobante queda con la razón social que lo emitió; libros y reportes se ven por una o todas juntas. Las retenciones a proveedores quedan fuera.
- **Módulos que toca:** Facturacion, Libros (lee)
- **Entrega:** 3
- **Permiso que exige:** `facturacion.razones_sociales`
- **Fuente:** §5.1 · §6.7 · D-299 · D-303

## H-ADM-36 · NO puede marcar ni levantar un Caso Complicado — *(negativa de permiso)*

- **Rol:** Administración
- **Historia:** Como Administración quiero que el botón de Caso Complicado no me aparezca si no tengo ese permiso para que ese bloqueo lo maneje solo quien tiene el permiso protegido.
- **Pantalla:** C.1 · Ficha del caso
- **Botón / acción:** Marcar Caso Complicado (no visible / rechazado por la API)
- **Criterio de aceptación (§5.2 · 6.1):** Poner y levantar la marca de Caso Complicado son dos permisos protegidos; hoy los tiene una sola persona. Sin ellos: ni "Marcar" ni "Levantar la marca" aparecen y la API responde prohibido a las dos acciones.
- **Módulos que toca:** Casos, Identidad
- **Entrega:** 1
- **Permiso que exige:** `¬ casos.marcar_complicado · ¬ casos.levantar_complicado`
- **Fuente:** §5.2 · §8 · dudas.md DH-16

## H-ADM-37 · NO puede tocar el panel de permisos — *(negativa de permiso)*

- **Rol:** Administración
- **Historia:** Como Administración quiero que no me aparezcan Usuarios ni Panel de permisos para que los permisos los maneje el administrador del sistema.
- **Pantalla:** C.11 · Panel de permisos
- **Botón / acción:** Entrar por URL directa → prohibido
- **Criterio de aceptación (§5.1 · 5.2):** El administrador da de alta a las personas, crea roles y define permisos; los demás roles no lo ven ni pueden hacerlo.
- **Módulos que toca:** Identidad
- **Entrega:** 1
- **Permiso que exige:** `¬ identidad.roles`
- **Fuente:** §5.1 · pack matriz

## H-ADM-38 · Vende un vehículo entero — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administración
- **Historia:** Como Administración quiero armar la venta de un vehículo entero con el vehículo como renglón para que salga con su comprobante, su remito y, si se fía, su cuenta corriente, aparte del mostrador de piezas.
- **Pantalla:** Circuito del 08 (§6.11, sin boceto) → C.6 · Nueva venta (renglón vehículo)
- **Botón / acción:** Vender vehículo entero
- **Criterio de aceptación (§6.1 · 6.7 · 6.11):** Se registra como cualquier otra venta: marca, modelo, año, dominio y certificado de baja cuando corresponde; el comprobante sale por el circuito normal de facturación, con remito de entrega y cuenta corriente con el plazo pactado. La facturación, la cuenta corriente y los cobros de vehículos se llevan aparte de los del desarmadero. Exige su propio permiso: no abre el resto de la venta del mostrador.
- **Módulos que toca:** Ventas, Facturacion (lee), Casos08 (lee), Casos (lee)
- **Entrega:** 3
- **Permiso que exige:** `ventas.vehiculo_entero`
- **Fuente:** §6.1 · §6.11 · D-291 · D-303 · minuta 15/16-sep (vehículos aparte del desarmadero) · minuta 15-oct · pack adm.ojo · dudas.md DH-04 (antes H-VEN-22)
