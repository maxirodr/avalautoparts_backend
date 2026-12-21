# Historias de usuario por rol — Aval Autopartes (NS-2026-039)

Inventario para la **puerta de staging** (prompt de desarrollo §7) y el método de testeo de dirección (`avalautoparts/docs/plan-de-testing.md`): **una sesión de navegador por historia, entrando con el usuario de ese rol**. Además, cada módulo que se termina se prueba con los 12 usuarios en todo lo que hace (`../qa/plan-de-pruebas.md` §4.11).

- **Fuente de los pasos:** el pack "Cómo funciona el sistema, persona por persona" (v1.8, `generar.mjs` → `PAGINAS` y `MATRIZ`).
- **Contrato:** documento v2.1 (`avalautoparts/docs/sdr/sdr-final.md`). Ante conflicto manda el v2.1; las diferencias están abajo.
- **Criterio de aceptación** de cada historia = la sección del documento citada. Lo que §9 deja fuera **no** es historia.
- **Entrega** según §11 y el reparto del bloque administrativo (04C/04CAM, compras y arranque del 08 en la 1; caja, conciliación, gastos, razones sociales y venta de vehículos enteros en la 3).
- **Permiso** `modulo.accion`: propuesta para la matriz editable; el catálogo completo está en `../qa/matriz-roles-modulos.md`.

## Archivos y conteo

| Rol | Archivo | Total | Entrega 1 | Entrega 2 | Entrega 3 | Del pack | Del v2.1 (sin paso en el pack) | Negativas de permiso |
|---|---|---|---|---|---|---|---|---|
| Administración | [`administracion.md`](administracion.md) | 37 | 31 | 1 | 5 | 17 | 18 | 2 |
| Predio (receptor y desarmador) | [`predio.md`](predio.md) | 19 | 12 | 7 | 0 | 11 | 4 | 4 |
| Buscador | [`buscador.md`](buscador.md) | 10 | 2 | 8 | 0 | 6 | 2 | 2 |
| Vendedor | [`vendedor.md`](vendedor.md) | 27 | 4 | 8 | 15 | 14 | 8 | 5 |
| Depósito y logística | [`deposito-logistica.md`](deposito-logistica.md) | 22 | 5 | 16 | 1 | 10 | 8 | 4 |
| Facturación | [`facturacion.md`](facturacion.md) | 19 | 0 | 0 | 19 | 8 | 7 | 4 |
| Supervisión y dirección | [`supervision-direccion.md`](supervision-direccion.md) | 28 | 8 | 9 | 11 | 15 | 11 | 2 |
| Administrador del sistema | [`administrador-sistema.md`](administrador-sistema.md) | 17 | 15 | 1 | 1 | 9 | 5 | 3 |
| **Total** | | **179** | **77** | **50** | **52** | **90** | **63** | **26** |

Los **47 pasos** del pack quedan todos cubiertos; algunos se partieron en más de una historia para que cada una tenga un solo criterio verificable (por ejemplo, el paso 4 de Administración —el trámite— quedó en cuatro historias). Las historias "Entra y ve…" salen del campo "al entrar ve" de cada página del pack.

## Formato de cada historia

`id · rol · "Como <rol> quiero <acción> para <objetivo>" · pantalla (Anexo C, C.x) · botón / acción · criterio (§) · módulos que toca · entrega · permiso · fuente`. "(lee)" junto a un módulo = lo consume sin escribir. En el texto de la historia no van códigos internos; la columna **fuente** sí los cita.

## Discrepancias pack (v1.8) ↔ documento (v2.1)

| Lo que dice el pack | Lo que dice el v2.1 | Resolución |
|---|---|---|
| Vendedor, paso 6: "si hay una pieza para reponer en el momento, el cambio se resuelve en el mostrador… si no, lo carga como reclamo" | §6.8 v2.1: el panel de reclamos **se usa para todos los casos**, también el cambio resuelto en el mostrador, y distingue uno de otro | Manda v2.1 → H-VEN-20 |
| Facturación, paso 3: "el RP y la oblea van solos en cada renglón" | §6.7 v2.1: en la **columna del código va el RP**; la descripción lleva **nombre de la pieza + oblea + RP** (y certificado de baja y 04D/IPV cuando corresponde); sin documentación, nombre + RP | Manda v2.1 → H-FAC-03 |
| Depósito paso 6 y Supervisión paso 4: compactar se decide desde la lista de candidatos (Compactación y chatarra), y "qué terminar de desarmar" lo decide supervisión | §6.1 v2.1: la **pantalla de logística** es donde quien organiza los movimientos, con su permiso, **decide qué vehículo se manda a desarmar o a compactar**; §6.4: se puede **compactar desde el patio**, al lado de "desarmar", con confirmación y motivo obligatorio. §6.5 sigue diciendo que la decisión de terminar de desarmar es de supervisores y mandos medios | Conviven por permiso → H-LOG-14, H-LOG-15, H-SUP-17 |
| Pack, página 4 (matriz): "Depósito y logística no entra al caso" | §6.1 v2.1: la pantalla de logística (traslados, bateas, pedidos a las grúas, vehículos con su ubicación y aptitud) la usa quien organiza los movimientos "con su permiso" | Propuesta: el rol entra a la **pantalla de logística** (módulo Casos), no a la ficha ni a Pagos y gastos → H-LOG-13, H-LOG-19 |
| Pack Depósito: no tiene el vehículo partido ni los tres grupos de piezas | §6.4 v2.1: chasis y cabina con el mismo RP y ubicación propia; piezas en tres grupos (sueltas, chasis, cabina; cabina solo camioneta y camión) | Agregada → H-LOG-07, H-VEN-02 |
| Pack Facturación: medios "contado, transferencia, tarjetas, Mercado Pago, cheques o cuenta corriente" | §6.7 v2.1: suma cheque físico y electrónico por separado, el pagaré (excepcional) y la **condición de pago** con varios medios, plazo, vencimiento y recargo calculado | Manda v2.1 → H-FAC-02 |
| Pack Facturación: no tiene cierre de caja, pendientes de facturar, control de cobertura del comprobante, concepto de lo que no va al comprobante, chatarra ni conformidad firmada | §6.7 y §6.8 v2.0/v2.1 | Agregadas → H-FAC-04, 05, 06, 09, 13, 14 |
| Pack Administración: no tiene conciliación, gastos generales, razones sociales ni el circuito del 08 (solo lo nombra en "para tener en cuenta") | §6.7 (v2.0) dice que **la acreditación la confirma administración**; §6.11 escribe el circuito del 08 | Agregadas → H-ADM-27 a 31, 33 a 35 |
| Pack Vendedor: no tiene renglón sujeto a consulta, estado del cobro, venta de pieza de otra sucursal, seña sobre pieza a confirmar, aviso de gestión abierta con el mismo cliente ni devolución sin reclamo | §6.6 y §6.8 v1.9/v2.0 | Agregadas → H-VEN-15 a 18, H-VEN-21 |
| Pack Supervisión, "lo que pide su autorización": no incluye la devolución o el cambio por encima del importe configurado | §6.8 v1.9: "por encima de un importe configurable lo aprueba un superior" | Agregada → H-SUP-13 |
| Pack Supervisión: no tiene el aviso de orden sin seña, el indicador de conversión, los cierres de caja ni la revisión de señas por vendedor | §6.6, §6.7, §6.10 v1.9/v2.0 | Agregadas → H-SUP-03, 15, 16, 21 |
| Pack Facturación, paso 4: "desde la entrega corre la garantía" | §6.8 v2.1: también cuando la pieza se despacha, y la conformidad se firma en pantalla o se adjunta | Manda v2.1 → H-FAC-08, H-FAC-09 |
| El plan de testing habla de "50 pasos repartidos en 8 roles" | `generar.mjs` (PAGINAS) tiene **47 pasos** (6 + 8 + 5 + 6 + 6 + 5 + 6 + 5); la diferencia probablemente viene del PDF "Las pantallas de cada rol", que numera pantallas, no pasos | Se transcribieron los 47 (algunos partidos en más de una historia para que cada una sea verificable) |
| Las pantallas del pack son las del Anexo C | El Anexo C v2.1 avisa que **no tienen boceto**: la pantalla de logística, el circuito del 08 y el bloque administrativo (caja, conciliación, gastos, razones sociales); tampoco la lista de pendientes de facturar | En esas historias la pantalla dice "(§x, sin boceto)"; se dibujan en la entrega que las lleva |

## Historias movidas (ids reservados)

Los ids no se reutilizan: una historia que cambió de rol o se partió queda en su archivo tachada, con la remisión, y no cuenta en el conteo ni en la matriz. Las historias que el runner corre con un usuario **con ajuste puntual** (§5.2) dicen "Precondición del runner".

| Id viejo | Historia | Pasa a | Motivo |
|---|---|---|---|
| H-ADM-24 | Carga las planillas de hoy con la herramienta de importación | H-SIS-15, H-SIS-16, H-SIS-17 | La importación no va al rol Administración completo: la tiene el Administrador del sistema y se suma como ajuste puntual a la persona designada por Aval para migrar; además se partió en tres, una por planilla y entrega (posiciones E1, planilla del buscador E2, lista de precios E3). |
| H-VEN-22 | Vende un vehículo entero | H-ADM-38 | La venta del vehículo entero la arma Administración (lleva el circuito del 08 y su facturación aparte del desarmadero), con el permiso propio `ventas.vehiculo_entero`; el vendedor de mostrador no lo tiene de arranque (negativa en H-VEN-28). |

## Dudas

Resueltas todas, ninguna abierta: ver [`../dudas.md`](../dudas.md).
