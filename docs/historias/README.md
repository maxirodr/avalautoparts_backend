# Historias de usuario por rol — Aval Autopartes (NS-2026-039)

Inventario para la **puerta de staging** (prompt de desarrollo §7) y el método de testeo de dirección (`avalautoparts/docs/plan-de-testing.md`): **una sesión de navegador por historia, entrando con el usuario de ese rol**.

- **Fuente de los pasos:** el pack "Cómo funciona el sistema, persona por persona" (v1.8, `generar.mjs` → `PAGINAS` y `MATRIZ`).
- **Contrato:** documento v2.1 (`avalautoparts/docs/sdr/sdr-final.md`). Ante conflicto manda el v2.1; las diferencias están abajo.
- **Criterio de aceptación** de cada historia = la sección del documento citada. Lo que §9 deja fuera **no** es historia.
- **Entrega** según §11 y el reparto del bloque administrativo (04C/04CAM, compras y arranque del 08 en la 1; caja, conciliación, gastos, razones sociales y venta de vehículos enteros en la 3).
- **Permiso** `modulo.accion`: propuesta para la matriz editable; el catálogo completo está en `../qa/matriz-roles-modulos.md`.

## Archivos y conteo

| Rol | Archivo | Total | Entrega 1 | Entrega 2 | Entrega 3 | Del pack | Del v2.1 (sin paso en el pack) | Negativas de permiso |
|---|---|---|---|---|---|---|---|---|
| Administración | [`administracion.md`](administracion.md) | 37 | 32 | 1 | 4 | 17 | 18 | 2 |
| Predio (receptor y desarmador) | [`predio.md`](predio.md) | 18 | 11 | 7 | 0 | 11 | 3 | 4 |
| Buscador | [`buscador.md`](buscador.md) | 9 | 1 | 8 | 0 | 6 | 1 | 2 |
| Vendedor | [`vendedor.md`](vendedor.md) | 26 | 4 | 8 | 14 | 14 | 8 | 4 |
| Depósito y logística | [`deposito-logistica.md`](deposito-logistica.md) | 20 | 5 | 15 | 0 | 10 | 7 | 3 |
| Facturación | [`facturacion.md`](facturacion.md) | 19 | 0 | 0 | 19 | 8 | 7 | 4 |
| Supervisión y dirección | [`supervision-direccion.md`](supervision-direccion.md) | 26 | 8 | 7 | 11 | 15 | 9 | 2 |
| Administrador del sistema | [`administrador-sistema.md`](administrador-sistema.md) | 13 | 13 | 0 | 0 | 9 | 1 | 3 |
| **Total** | | **168** | **74** | **46** | **48** | **90** | **54** | **24** |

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

## Dudas (con propuesta: la más cercana a cómo trabajan hoy)

| # | Duda | Fuente | Propuesta |
|---|---|---|---|
| 1 | Quién corre la herramienta de importación de planillas (posiciones por sector, planilla del buscador, lista de precios) | §10 (no nombra rol) | Administración para posiciones y planilla del buscador (H-ADM-24); la lista de precios quien tiene el permiso de precios (H-SUP-20). Hoy esas planillas las maneja una persona de la empresa que acompaña la carga: se le da `importacion.ejecutar` con su rol. |
| 2 | Quién sube el extracto bancario | §6.7: solo dice que la acreditación "la confirma administración" | Administración sube y confirma (H-ADM-33). |
| 3 | Quién registra los gastos generales y da de alta las razones sociales | §6.7 (no nombra rol) | Administración (Compras ya lleva la plata del vehículo) — H-ADM-34, H-ADM-35. |
| 4 | Quién arma la venta de un vehículo entero (08) | §6.1 "se registra como cualquier otra venta"; §6.11 no dice quién vende | La arma quien tenga `ventas.crear`: el vendedor (H-VEN-22) y, como hoy el 08 se lleva aparte desde administración, Administración con ese permiso sumado. |
| 5 | Quién decide que un 08 antieconómico vuelve a baja | §6.11 "se configura desde el panel de permisos" | Supervisión y dirección (H-SUP-23). |
| 6 | Quién carga la constancia de compactación | §6.4 (no nombra rol) | Administración, en Documentos del caso (H-ADM-26). |
| 7 | Quién edita el tope de zonas y sectores y la capacidad de las estanterías | §6.2 y §6.4 "ustedes lo editan" | Supervisión y dirección desde la planificación del predio (H-SUP-05); la capacidad de estantería, quien crea la estantería (depósito). |
| 8 | Quién marca "listo para compactar" de arranque | §6.4 "lo definen ustedes desde el panel de permisos" | Supervisión y dirección + quien organiza los movimientos en Depósito y logística (H-SUP-17, H-LOG-15, H-LOG-16). |
| 9 | En qué entrega cae la pantalla de logística | §6.1 la describe; §11 no la nombra | Ver traslados y bateas: Entrega 1 (con el caso) — H-LOG-13. Mandar a desarmar y compactar desde ahí: Entrega 2 (con órdenes y compactación) — H-LOG-14, H-LOG-15. |
| 10 | Pegar la oblea en el depósito: ¿Entrega 1 o 2? | §11: Entrega 1 trae "el trámite de baja con sus obleas"; Entrega 2 "el depósito con sus estanterías" | Entrega 2 (es la pantalla del depósito); la Entrega 1 solo importa la planilla y lleva el stock de obleas. |
| 11 | El panel de supervisión es Entrega 3, pero la lista de más desarmados y la de candidatos se usan desde la Entrega 2 | §11 Entrega 2 (compactación) vs Entrega 3 (panel) | En la Entrega 2 se ven desde Compactación y chatarra y la pantalla de logística (H-SUP-17 queda en Entrega 2); el panel las repite en la 3. |
| 12 | Las tandas de confirmación de piezas sugeridas: quién y en qué pantalla | §10 "en tandas dedicadas que organizan ustedes" | Buscador (o quien tenga `stock.confirmar_pieza`) sobre la ficha del vehículo, desde la Entrega 1 porque el stock del predio se carga ahí (H-BUS-07). |
| 13 | Quién toma la firma de conformidad | §6.8 "quién la tomó"; §8 lo deja para la entrega | La caja que entrega (H-FAC-09); si despacha el depósito, el mismo permiso `posventa.conformidad`. |
| 14 | Pieza sin precio: "deja el precio cargado para la próxima" | §6.6, frente a "quién puede modificar precios se configura" | El vendedor consulta y lo carga quien tiene `ventas.modificar_precios`; no se hizo historia de vendedor cargando precio. |
| 15 | El supervisor ve "solo las operaciones que ellos ejecutan" o "lo de su área" | §5.2 (operaciones que ejecutan, "si quisieron decir su equipo, márquenlo") vs §6.10 y C.10 ("cada supervisor, lo de su área") | Arrancar como dice §5.2 y dejarlo como casillero (H-SUP-26); preguntar en la Entrega 1 si es su equipo. |
| 16 | Quién levanta la marca de Caso Complicado | §8 (hoy solo está definido quién la pone) | El mismo permiso protegido pone y levanta (H-SUP-22). |
| 17 | Quién cambia la ubicación de un vehículo ya recibido | §6.2 "quien tenga ese permiso"; §5.1 dice que los choferes de grúa cambian la ubicación | Receptor y choferes, con `predio.cambiar_ubicacion` (H-PRE-04, H-LOG-11). |
| 18 | Avisos por correo: ¿lo activa cada usuario o el administrador? | §4 "configurable por usuario" | Las dos cosas: el administrador lo activa (H-SIS-09) y cada uno lo cambia en Mi cuenta. |
| 19 | Inicio de Buscador, Depósito, Facturación y Administrador del sistema | El pack lo marca como "proponemos que al entrar vea…"; el documento solo fija el del receptor, el desarmador, la dirección y el vendedor | Se tomó la propuesta del pack; se valida en la entrega. |
