# Historias — Facturación

> La caja de cada sucursal, desde la computadora.

**Fuente de los pasos:** Facturación (pack, pág. 10), `avalautoparts/docs/entregas/2026-10-28-pack-flujo-por-usuario/generar.mjs` (v1.8). **Manda el documento v2.1** (`avalautoparts/docs/sdr/sdr-final.md`): el criterio de cada historia es la sección citada. Las marcadas *(del documento v2.1, sin paso en el pack)* son pasos que el pack no tenía; las *(negativa de permiso)* prueban lo que este rol **no** debe poder hacer —el runner entra con el usuario de este rol y espera el botón oculto **y** la API respondiendo prohibido—.

**Cómo se lee el permiso:** `modulo.accion` es el casillero propuesto para la matriz editable (§5.2). `¬ permiso` = el rol de arranque **no** lo tiene. "(lee)" en módulos = consume datos de ese módulo sin escribir en él.

## Índice

| Id | Historia | Entrega | Permiso | Origen |
|---|---|---|---|---|
| H-FAC-01 | Entra y ve las ventas que llegaron para cobrar | 3 | `facturacion.cobrar` | pack |
| H-FAC-02 | Cobra con uno o varios medios | 3 | `facturacion.cobrar` | pack |
| H-FAC-03 | Emite el comprobante con el RP en el código | 3 | `facturacion.emitir` | pack |
| H-FAC-04 | Recibe el aviso antes de emitir si el comprobante no cubre lo documentado | 3 | `facturacion.emitir` | del documento v2.1, sin paso en el pack |
| H-FAC-05 | Registra el concepto de lo que no va al comprobante | 3 | `facturacion.emitir` | del documento v2.1, sin paso en el pack |
| H-FAC-06 | Deja en pendientes de facturar la pieza con documentación vendida sin factura | 3 | `facturacion.pendientes` | del documento v2.1, sin paso en el pack |
| H-FAC-07 | Sigue vendiendo si ARCA no responde | 3 | `facturacion.emitir` | pack |
| H-FAC-08 | Entrega con remito y factura todo o una parte | 3 | `facturacion.remito` | pack |
| H-FAC-09 | Toma la conformidad de la entrega | 3 | `posventa.conformidad` | del documento v2.1, sin paso en el pack |
| H-FAC-10 | Emite la nota de crédito de un reclamo | 3 | `facturacion.nota_credito` | pack |
| H-FAC-11 | Lleva la cuenta corriente del cliente | 3 | `facturacion.cuenta_corriente` | pack |
| H-FAC-12 | Consulta la operación de otra sucursal al entregar | 3 | `facturacion.ver_otras_sucursales` | pack |
| H-FAC-13 | Cierra la caja del día | 3 | `facturacion.cierre_caja` | del documento v2.1, sin paso en el pack |
| H-FAC-14 | Factura la venta de chatarra | 3 | `facturacion.emitir` | del documento v2.1, sin paso en el pack |
| H-FAC-15 | Factura la salida de un 08 y el recupero al cliente | 3 | `facturacion.emitir` | del documento v2.1, sin paso en el pack |
| H-FAC-16 | NO factura ni entrega una pieza pendiente de habilitación | 3 | `¬ facturacion.emitir (pieza no habilitada)` | negativa de permiso |
| H-FAC-17 | NO pone la oblea de una pieza en el renglón de otra | 3 | `¬ (regla, ningún permiso lo habilita)` | negativa de permiso |
| H-FAC-18 | NO factura lo de otra sucursal | 3 | `¬ facturacion.emitir (otra sucursal)` | negativa de permiso |
| H-FAC-19 | NO da por acreditada una transferencia | 3 | `¬ facturacion.conciliar` | negativa de permiso |

## H-FAC-01 · Entra y ve las ventas que llegaron para cobrar

- **Rol:** Facturación
- **Historia:** Como Facturación quiero entrar y ver las ventas que llegaron para cobrar para atender la caja sin volver a cargar nada.
- **Pantalla:** C.0 · El inicio de cada rol → C.7 · Cobro y facturación
- **Botón / acción:** Entrar
- **Criterio de aceptación (§4 · 6.7):** La venta llega ya armada, con sus piezas, su RP y su oblea.
- **Módulos que toca:** Identidad (lee), Facturacion, Ventas (lee), Avisos (lee)
- **Entrega:** 3
- **Permiso que exige:** `facturacion.cobrar`
- **Fuente:** pack Facturación, "abre" (propuesta) · paso 1

## H-FAC-02 · Cobra con uno o varios medios

- **Rol:** Facturación
- **Historia:** Como Facturación quiero cobrar la seña, el saldo o el total con uno o varios medios, cada uno con su importe para que quede la condición de pago de la operación.
- **Pantalla:** C.7 · Cobro y facturación
- **Botón / acción:** Cobrar
- **Criterio de aceptación (§6.7 · 6.6):** Contado, transferencia, tarjetas, cheques, cuenta corriente, Mercado Pago y pagaré; con plazo, vencimiento y recargo de tarjeta calculado; la seña se cobra con su comprobante y queda a cuenta del cliente. Al cobrarla la seña queda tomada: la pieza se reserva 15 días y la orden de desarme se marca señada; si es por transferencia queda pendiente de acreditar hasta que administración la confirma.
- **Módulos que toca:** Facturacion, Ventas
- **Entrega:** 3
- **Permiso que exige:** `facturacion.cobrar`
- **Fuente:** pack Facturación paso 2 · §6.7 v2.0 · D-104 · D-293 · dudas.md DN-16

## H-FAC-03 · Emite el comprobante con el RP en el código

- **Rol:** Facturación
- **Historia:** Como Facturación quiero emitir Factura A o B por ARCA o el comprobante interno de respaldo para que el renglón salga completo sin escribirlo a mano.
- **Pantalla:** C.7 · Cobro y facturación
- **Botón / acción:** Emitir comprobante
- **Criterio de aceptación (§6.7 · 12.3):** Con su CAE; en la columna del código va el RP; la descripción lleva nombre de la pieza, oblea (RUDAC) y RP, más certificado de baja y número de 04D o IPV cuando corresponde; sin documentación: nombre y RP.
- **Módulos que toca:** Facturacion, Libros (lee)
- **Entrega:** 3
- **Permiso que exige:** `facturacion.emitir`
- **Fuente:** pack Facturación paso 3 (corregido por D-306)

## H-FAC-04 · Recibe el aviso antes de emitir si el comprobante no cubre lo documentado — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Facturación
- **Historia:** Como Facturación quiero que el sistema me avise antes de emitir si el comprobante no cubre lo que la forma de pago deja documentado para no depender de que alguien lo tenga presente.
- **Pantalla:** C.7 · Cobro y facturación
- **Botón / acción:** Emitir comprobante
- **Criterio de aceptación (§6.7):** "El comprobante cubre al menos lo que la forma de pago deja documentado": el sistema lo controla y avisa antes de emitir, sin bloquear. Si el total del comprobante es menor que lo cobrado con medios documentados (menos lo ya facturado de esa venta), muestra la diferencia y pide confirmarla; queda registrado quién confirmó, cuándo y por cuánto. Sin confirmación no se emite. Qué se factura sigue siendo decisión de la empresa.
- **Módulos que toca:** Facturacion
- **Entrega:** 3
- **Permiso que exige:** `facturacion.emitir`
- **Fuente:** §6.7 · D-274 · D-282 · dudas.md DN-14

## H-FAC-05 · Registra el concepto de lo que no va al comprobante — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Facturación
- **Historia:** Como Facturación quiero elegir un concepto de la lista para la parte de la venta que no se incluye en el comprobante para que quede cuánto y en concepto de qué.
- **Pantalla:** C.7 · Cobro y facturación
- **Botón / acción:** Elegir concepto
- **Criterio de aceptación (§6.7):** Concepto elegido de una lista corta que arma la empresa y se puede ampliar.
- **Módulos que toca:** Facturacion
- **Entrega:** 3
- **Permiso que exige:** `facturacion.emitir`
- **Fuente:** §6.7 · D-301

## H-FAC-06 · Deja en pendientes de facturar la pieza con documentación vendida sin factura — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Facturación
- **Historia:** Como Facturación quiero que la pieza con documentación que no se factura por ARCA quede en una lista para saber qué obleas salieron facturadas y cuáles no.
- **Pantalla:** Pendientes de facturar (§6.7, sin boceto)
- **Botón / acción:** No facturar por ARCA · Ver pendientes · Facturar
- **Criterio de aceptación (§6.7):** La lista guarda oblea, RP y la venta de la que salió; al facturarse queda en qué comprobante de ARCA se facturó cada una.
- **Módulos que toca:** Facturacion, Ventas (lee)
- **Entrega:** 3
- **Permiso que exige:** `facturacion.pendientes`
- **Fuente:** §6.7 · D-309

## H-FAC-07 · Sigue vendiendo si ARCA no responde

- **Rol:** Facturación
- **Historia:** Como Facturación quiero registrar la venta y el cobro aunque ARCA no responda para no perder la operación ni facturarla dos veces.
- **Pantalla:** C.7 · Cobro y facturación
- **Botón / acción:** Emitir (ARCA caído)
- **Criterio de aceptación (§6.7):** La pieza puede entregarse con su remito; el comprobante queda en la bandeja de pendientes, el sistema reintenta solo y avisa; ninguna operación se pierde ni termina facturada dos veces.
- **Módulos que toca:** Facturacion, Avisos
- **Entrega:** 3
- **Permiso que exige:** `facturacion.emitir`
- **Fuente:** pack Facturación "para tener en cuenta"

## H-FAC-08 · Entrega con remito y factura todo o una parte

- **Rol:** Facturación
- **Historia:** Como Facturación quiero emitir el remito de entrega y facturar contra él el total, un porcentaje, un monto o los renglones que elija para que desde la entrega corra la garantía.
- **Pantalla:** C.7 · Remito de entrega
- **Botón / acción:** Emitir remito · Facturar parcial
- **Criterio de aceptación (§6.7 · 6.8):** El remito sale con piezas, RP y oblea; la entrega o el retiro quedan con su fecha y desde ahí corren 30 días (motores y cajas) o 15 (general).
- **Módulos que toca:** Facturacion, Posventa, Stock
- **Entrega:** 3
- **Permiso que exige:** `facturacion.remito`
- **Fuente:** pack Facturación paso 4

## H-FAC-09 · Toma la conformidad de la entrega — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Facturación
- **Historia:** Como Facturación quiero que el cliente firme el remito en el celular o la tablet, o adjuntar el papel firmado para que la conformidad quede archivada con la operación.
- **Pantalla:** C.7 · Remito de entrega
- **Botón / acción:** Firmar en pantalla · Adjuntar firmado
- **Criterio de aceptación (§6.8):** El trazo queda guardado junto al comprobante con fecha y quién la tomó, o el papel escaneado; el sistema captura y guarda (el valor documental lo define el contador).
- **Módulos que toca:** Posventa, Facturacion
- **Entrega:** 3
- **Permiso que exige:** `posventa.conformidad`
- **Fuente:** §6.8 · D-287

## H-FAC-10 · Emite la nota de crédito de un reclamo

- **Rol:** Facturación
- **Historia:** Como Facturación quiero emitir la nota de crédito encadenada con la factura original para que la pieza vuelva al stock con su oblea y su historia.
- **Pantalla:** C.7 · Nota de crédito · C.8 · Reclamo con su recorrido
- **Botón / acción:** Emitir nota de crédito
- **Criterio de aceptación (§6.7 · 6.8):** El reclamo se deriva a facturación sin volver a cargar nada; la pieza que vuelve conserva oblea y número, y se vuelve a vender o va a compactación.
- **Módulos que toca:** Facturacion, Posventa, Stock
- **Entrega:** 3
- **Permiso que exige:** `facturacion.nota_credito`
- **Fuente:** pack Facturación paso 5

## H-FAC-11 · Lleva la cuenta corriente del cliente

- **Rol:** Facturación
- **Historia:** Como Facturación quiero registrar saldos, pagos y recibos de cada cliente con cuenta para saber quién está al día sin sacar la cuenta a mano.
- **Pantalla:** C.7 · Cuenta corriente · C.6 · Ficha del cliente
- **Botón / acción:** Registrar pago · Emitir recibo
- **Criterio de aceptación (§6.7):** Saldos, pagos y recibos; lo que hoy vive en el sistema de escritorio pasa al integral.
- **Módulos que toca:** Facturacion
- **Entrega:** 3
- **Permiso que exige:** `facturacion.cuenta_corriente`
- **Fuente:** pack Facturación paso 5

## H-FAC-12 · Consulta la operación de otra sucursal al entregar

- **Rol:** Facturación
- **Historia:** Como Facturación quiero ver la operación de otra sucursal para entregar un producto que se vendió allá.
- **Pantalla:** C.7 · Cobro y facturación
- **Botón / acción:** Buscar operación (otra sucursal)
- **Criterio de aceptación (§5.1 · 6.6 · 6.7):** Cada cajero factura lo de su sucursal y puede consultar las operaciones de las otras.
- **Módulos que toca:** Facturacion, Ventas (lee)
- **Entrega:** 3
- **Permiso que exige:** `facturacion.ver_otras_sucursales`
- **Fuente:** pack Facturación "para tener en cuenta"

## H-FAC-13 · Cierra la caja del día — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Facturación
- **Historia:** Como Facturación quiero cerrar mi caja con lo cobrado abierto por medio de pago e imprimirlo para rendir el día con la diferencia explicada.
- **Pantalla:** Cierre de caja (§6.7, sin boceto)
- **Botón / acción:** Cerrar caja · Imprimir
- **Criterio de aceptación (§6.7):** Por cajero y por sucursal, con el detalle detrás de cada número; si lo contado no coincide, la diferencia queda con su comentario y quién cerró. No es contabilidad.
- **Módulos que toca:** Facturacion
- **Entrega:** 3
- **Permiso que exige:** `facturacion.cierre_caja`
- **Fuente:** §6.7 · D-303

## H-FAC-14 · Factura la venta de chatarra — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Facturación
- **Historia:** Como Facturación quiero registrar la venta de chatarra con su comprobante para que la salida por compactación quede como una venta.
- **Pantalla:** C.4 · Compactación y chatarra · C.7 · Cobro y facturación
- **Botón / acción:** Facturar chatarra
- **Criterio de aceptación (§6.4 · 11 (Entrega 3)):** Una venta más, con su comprobante, incluida la facturación a la compactadora.
- **Módulos que toca:** Facturacion, Stock
- **Entrega:** 3
- **Permiso que exige:** `facturacion.emitir`
- **Fuente:** §6.4 · §11

## H-FAC-15 · Factura la salida de un 08 y el recupero al cliente — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Facturación
- **Historia:** Como Facturación quiero emitir la factura de salida del 08 y facturar lo que se le recupera al cliente desde su cuenta corriente para cerrar el caso con todos sus comprobantes.
- **Pantalla:** Circuito del 08 (§6.11, sin boceto) · C.7 · Cuenta corriente
- **Botón / acción:** Emitir factura de salida · Facturar recupero
- **Criterio de aceptación (§6.11 · 11):** La factura de salida es obligatoria si el vehículo estuvo a nombre de la empresa o entró con factura o autofactura; el mantenimiento del vehículo ya vendido va a la cuenta corriente del cliente y sale a facturación o con remito.
- **Módulos que toca:** Facturacion, Casos08
- **Entrega:** 3
- **Permiso que exige:** `facturacion.emitir`
- **Fuente:** §6.11 · D-303

## H-FAC-16 · NO factura ni entrega una pieza pendiente de habilitación — *(negativa de permiso)*

- **Rol:** Facturación
- **Historia:** Como Facturación quiero que el sistema no me deje facturar ni entregar una pieza cuyo trámite no está finalizado para no comercializar algo que el ente no habilitó.
- **Pantalla:** C.7 · Cobro y facturación · Remito de entrega
- **Botón / acción:** Emitir / Entregar (pieza pendiente de habilitación)
- **Criterio de aceptación (§6.3):** "Lo que no deja es facturarla ni entregarla hasta que el trámite la habilite."
- **Módulos que toca:** Facturacion, Tramites (lee)
- **Entrega:** 3
- **Permiso que exige:** `¬ facturacion.emitir (pieza no habilitada)`
- **Fuente:** pack Facturación "para tener en cuenta"

## H-FAC-17 · NO pone la oblea de una pieza en el renglón de otra — *(negativa de permiso)*

- **Rol:** Facturación
- **Historia:** Como Facturación quiero que cada oblea solo se pueda facturar en el renglón de su propia pieza para no falsear la trazabilidad de la oblea.
- **Pantalla:** Pendientes de facturar · C.7 · Cobro y facturación
- **Botón / acción:** Facturar oblea pendiente en otro renglón
- **Criterio de aceptación (§6.7):** "Cada oblea se factura en el renglón de su propia pieza: una oblea queda atada a su pieza de por vida."
- **Módulos que toca:** Facturacion, Stock (lee)
- **Entrega:** 3
- **Permiso que exige:** `¬ (regla, ningún permiso lo habilita)`
- **Fuente:** §6.7 · D-304 · D-309

## H-FAC-18 · NO factura lo de otra sucursal — *(negativa de permiso)*

- **Rol:** Facturación
- **Historia:** Como Facturación quiero poder consultar las otras sucursales pero facturar solo en la mía para que cada caja rinda lo suyo.
- **Pantalla:** C.7 · Cobro y facturación
- **Botón / acción:** Emitir en punto de venta de otra sucursal
- **Criterio de aceptación (§6.7):** "Cada cajero factura lo de su sucursal, como hoy, y puede consultar las operaciones de las otras."
- **Módulos que toca:** Facturacion, Identidad
- **Entrega:** 3
- **Permiso que exige:** `¬ facturacion.emitir (otra sucursal)`
- **Fuente:** §6.7

## H-FAC-19 · NO da por acreditada una transferencia — *(negativa de permiso)*

- **Rol:** Facturación
- **Historia:** Como Facturación quiero que la transferencia quede pendiente de acreditar hasta que administración la confirme para que nunca se dé por buena sola.
- **Pantalla:** C.7 · Cobro y facturación
- **Botón / acción:** Confirmar acreditación (no disponible)
- **Criterio de aceptación (§6.6 · 6.7):** "Una acreditación nunca se da por buena sola: la confirma administración."
- **Módulos que toca:** Facturacion, Identidad
- **Entrega:** 3
- **Permiso que exige:** `¬ facturacion.conciliar`
- **Fuente:** §6.7
