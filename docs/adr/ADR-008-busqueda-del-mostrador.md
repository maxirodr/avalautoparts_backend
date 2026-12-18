# ADR-008 — La consulta del mostrador (read model)

- **Estado:** propuesto (Sprint 0, 18-dic-2026) — pendiente de aprobación de Juani.
- **Rol que lo firma:** CTO / Arquitecto (con el DBA para índices y EXPLAIN).
- **Fuentes:** documento del sistema v2.1 §6.4 ("la consulta del mostrador se responde en segundos": por pieza, RP, oblea, marca / modelo / año / versión / combustible, o ubicación; piezas en estantería de **cada sucursal** y las **todavía puestas en los vehículos**; foto; precio sugerido desde la Entrega 3; "ver los precios es un permiso"), §6.5 (equivalencias con rango de años), §6.3 (pendiente de habilitación visible), §6.6 (pieza señada: con quién y desde cuándo), D-281/D-288/D-307 (vehículo partido), §12.1; prompt §3 ("read model / proyección para la consulta del mostrador").

## Contexto

Es **la pantalla crítica** del sistema y el primer criterio de aceptación (§12.1). La respuesta tiene que juntar datos de cinco dueños distintos:

| Dato | Dueño |
|---|---|
| la pieza, su estado de conservación, sus fotos, dónde está (estantería, vehículo, chasis o cabina), grupo, confirmada / sugerida, con / sin documentación, equivalencias | Stock |
| marca, modelo, versión, año, combustible, tipo de vehículo, RP, fotos del caso | Casos |
| zona y sector del vehículo en el predio | Predio |
| oblea asignada, habilitación y paso del trámite | Tramites |
| reserva (cliente y desde cuándo), precio sugerido | Ventas |

Resolver eso con `join`s en cada búsqueda viola los límites de módulos (ADR-002) y escala mal con los filtros combinados. Volumen: ~3.500 vehículos × ~50 piezas ≈ **175.000 piezas**, creciendo 5.000–7.500 por mes y saliendo otras tantas por venta y compactación.

## Decisión

### 1. Una tabla de proyección, dueña Stock

`mostrador_piezas`: **una fila por pieza visible en el mostrador** (en estantería, puesta en un vehículo o en una estructura, reservada o pendiente de habilitación). Las piezas vendidas y entregadas, compactadas, descartadas o dadas de baja **salen** de la proyección (siguen en `piezas`, con su historia).

| Grupo | Columnas |
|---|---|
| identidad | `pieza_id` (PK), `pieza_uuid`, `caso_id`, `rp`, `oblea_numero` (para mostrar, con ceros), `oblea_sin_ceros` (identidad, ADR-009), `codigo_historico` (§10) |
| qué es | `pieza_catalogo_id`, `nombre_pieza`, `codigo_equivalencia_id`, `grupo` (`suelta` / `chasis` / `cabina`), `es_corte` |
| vehículo | `marca_id`, `modelo_id`, `version`, `anio`, `combustible`, `tipo_vehiculo` |
| estado | `confirmacion` (`sugerida` / `confirmada`), `con_documentacion`, `estado_pieza`, `conservacion`, `habilitada`, `paso_tramite` |
| dónde | `donde` (`estanteria` / `vehiculo` / `estructura`), `ubicacion_id` (sucursal o depósito o predio), `estanteria_id`, `estructura_id`, `zona_id`, `sector_id`, `etiqueta_ubicacion` (texto listo para mostrar) |
| reserva | `reservada`, `reserva_cliente_nombre`, `reserva_desde`, `reserva_hasta` |
| foto | `foto_archivo_uuid` (la propia si tiene; si no, la del caso — regla §6.4 resuelta al proyectar) |
| control | `proyectado_at`, `version_fuente` |

**El precio sugerido no se proyecta** (ver punto 4).

### 2. Cómo se mantiene: reproyectar desde la fuente

- Un único `ProyectarPiezaEnMostrador(piezaId)` **reconstruye la fila completa** leyendo de las fuentes (Stock propio + `Contracts` de Casos, Predio, Tramites y Ventas) y hace `upsert` (o la borra si ya no corresponde). No aplica deltas: el resultado no depende del orden en que lleguen los eventos ni de cuántas veces se repitan. **Es idempotente por construcción.**
- **Disparadores** (eventos async, cola `proyecciones` con su propio worker, ADR-002 §3):

| Evento | Piezas que se reproyectan |
|---|---|
| `VehiculoRecibido` (después de cargar las sugeridas), `PiezaStockeada`, `PiezaConfirmada`, `PiezaMovida`, `PiezaRecibidaEnDestino`, `FaltanteRegistrado`, `AjusteStockAplicado` | esa pieza |
| `VehiculoUbicado`, `VehiculoMovido`, `VehiculoPartido`, `VehiculoActualizado` (cambió marca/modelo/año) | todas las del vehículo (~50) |
| `ObleaAsignada` | esa pieza |
| `TramiteFinalizado` | todas las del vehículo |
| `SeniaTomada`, `ReservaLiberada`, `EntregaRegistrada`, `NotaCreditoEmitida` | las piezas de la operación |
| `CompactacionRegistrada` | todas las del vehículo (salen) |
| cambio en la tabla de equivalencias | las piezas de ese código (job por lotes de 500) |

- **Consistencia eventual de menos de un segundo**, y **no importa para las reglas**: la proyección es solo para mostrar. Lo que no puede fallar (no vender dos veces una pieza, no compactar algo señado) se decide siempre contra la **fuente**, con lock, dentro de la Action (ADR-003). Si el mostrador mostrara una pieza disponible que hace 500 ms se reservó, la venta la rechaza con el mensaje correcto.
- **Red de seguridad nocturna**: `mostrador:verificar` recorre todas las piezas por lotes, compara `version_fuente` y reproyecta lo que difiera; informa la cantidad de correcciones (si no es cero, hay un evento sin listener: es un bug). `mostrador:reconstruir` regenera la tabla completa en una tabla sombra y la intercambia (`RENAME TABLE`) sin cortar el servicio — se usa tras la importación inicial.

### 3. La búsqueda

`GET /api/v1/stock/mostrador` → `ConsultaMostradorQuery` (query object con filtros componibles, ADR-003):

| Búsqueda | Cómo se resuelve | Índice |
|---|---|---|
| **por pieza** | la SPA autocompleta contra el catálogo (unos cientos de entradas, códigos 010 a 1422, más alias; búsqueda por nombre en memoria del servidor con cache) y manda `pieza_catalogo_id`; la búsqueda es por id | `(pieza_catalogo_id, modelo_id, anio)` |
| **por pieza para un vehículo** (con equivalencias, §6.5) | se resuelven primero los `codigo_equivalencia_id` que aplican a ese modelo y año (tabla chica, cacheada) y se busca `codigo_equivalencia_id IN (…) OR (pieza_catalogo_id = ? AND modelo_id = ? AND anio = ?)`; las equivalentes vienen marcadas como tales | `(codigo_equivalencia_id)` |
| **por RP** | exacto | `(rp)` |
| **por oblea** | se normaliza con `NumeroOblea::parse` (ADR-009) y se busca exacto por su forma **sin ceros a la izquierda** (la misma oblea viene con 8, 10 o ~7 dígitos según el papel); acepta lo que lee la cámara (QR o código de barras) | `UNIQUE(oblea_sin_ceros)` |
| **por marca / modelo / año / versión / combustible** | combinables | `(marca_id, modelo_id, anio, combustible)` |
| **por ubicación** | sucursal / depósito / estantería / predio-zona-sector | `(ubicacion_id, estanteria_id)`, `(sector_id)` |
| **código histórico** (§10) | exacto | `(codigo_historico)` |

- La respuesta viene **agrupada como la pide el documento**: primero lo que está **en estantería, por sucursal**, después lo **puesto en vehículos** (con su grupo suelta / chasis / cabina y la ubicación del vehículo o de la estructura). Paginada (25 por página).
- Cada fila trae lo que el vendedor necesita para actuar sin volver a buscar: estado, confirmada o sugerida ("a confirmar"), habilitada o "pendiente de habilitación" con el paso del trámite, reservada (a quién y desde cuándo), foto (thumbnail autorizado, ADR-007), y los UUID para **sumar a la venta**, **pedir el desarme** o **mandar a consultar al buscador** (endpoints de Ventas y Ordenes; cada acción se habilita con la entrega de su módulo).
- **Lo que no hace falta y no se hace**: motor de búsqueda externo (Elasticsearch, Meilisearch), FULLTEXT sobre la proyección. Las búsquedas del mostrador son por **atributos estructurados**, no por texto libre; el único texto libre (el nombre de la pieza) se resuelve contra el catálogo, que es chico.

### 4. Precio sugerido: se compone, no se proyecta

- El precio depende de reglas de la lista (pieza, marca, modelo, versión, combustible, año o rango, variante) que son de **Ventas**, y la dependencia va **de Ventas hacia Stock**, no al revés (ADR-002): Stock no puede pedírselo a Ventas. Además, proyectarlo obligaría a reproyectar miles de filas en cada cambio de la lista.
- Por eso: quien tiene el permiso **`precios.ver`** recibe, en paralelo a la búsqueda, `POST /api/v1/ventas/precios-sugeridos` con los UUID de la página (máximo 25). Ventas lee los atributos de cada pieza por `DisponibilidadPieza::atributosParaPrecio` y aplica su regla; cache de 5 minutos por (regla, atributos), invalidada por `PrecioActualizado`.
- Quien no tiene el permiso **no hace esa llamada y, si la hiciera, recibe 403**: el precio nunca viaja a quien no debe verlo (ADR-004).
- Desde la Entrega 3 (cuando existe la lista); antes, la columna no aparece.

### 5. Por qué MySQL alcanza

- 175.000 filas × ~450 bytes ≈ **80 MB** de datos + ~60 MB de índices: **entra entero en el buffer pool** de un servidor modesto (1 GB asignado a InnoDB sobra). A 5 años, con el ritmo de entrada y salida actual, sigue por debajo del millón de filas, que sigue siendo cómodo con estos índices.
- Todas las búsquedas del punto 3 son por igualdad o rango sobre columnas indexadas y devuelven decenas de filas: son consultas de **milisegundos**. No hay `LIKE '%…%'` sobre la tabla grande ni `ORDER BY` sin índice (el orden por defecto es `(donde, ubicacion_id, rp)` y está cubierto).
- Si algún filtro combinado no usara índice, se agrega el índice compuesto correspondiente (decisión del DBA con EXPLAIN), no un motor nuevo.

### 6. Objetivo de latencia medible

| Medida | Objetivo | Cómo se mide |
|---|---|---|
| Tiempo del endpoint `GET /stock/mostrador` en el servidor, **p95** | **≤ 300 ms** | test de rendimiento con un dataset sintético de 3.500 vehículos × 50 piezas (seeder `MostradorVolumenSeeder`, datos ficticios), 200 búsquedas representativas de cada tipo; corre en la corrida nocturna de CI, no en cada PR |
| `POST /ventas/precios-sugeridos` (25 piezas), p95 | ≤ 200 ms | mismo test |
| Del Enter a la lista pintada en la computadora del mostrador | **≤ 1,5 s** | Playwright E2E del rol Vendedor en staging, con el mismo volumen |
| Retraso de la proyección tras un evento, p95 | ≤ 2 s | métrica `proyectado_at − ocurrido_at` en el log de la cola `proyecciones` |
| Correcciones de `mostrador:verificar` | 0 | reporte nocturno; distinto de cero = bug |

Además, el DBA deja en `docs/modelo-datos.md` el **EXPLAIN** de cada tipo de búsqueda sobre el dataset de volumen, sin `type: ALL`.

### 7. Ocupación del predio (el otro read model)

No necesita tabla propia: es un agregado sobre las ubicaciones vigentes de ~3.500 vehículos (`retirado_at IS NULL`) agrupado por predio, zona y sector, con índice `(sector_id, retirado_at)`. Se implementa como query object en Predio (`OcupacionPredioQuery`) y se cachea 30 segundos. Si con datos reales pasara de 100 ms, se materializa con el mismo patrón de este ADR.

## Alternativas descartadas

- **Consultar las tablas fuente con `join`s.** Rompe los límites de módulos y cada filtro nuevo es una consulta más difícil de optimizar.
- **Elasticsearch / Meilisearch / OpenSearch.** Un servicio más que operar, sincronizar y respaldar para un volumen que MySQL resuelve en milisegundos; las búsquedas son estructuradas, no de texto.
- **Proyección con deltas** (sumar/restar según el evento). Frágil ante eventos duplicados o desordenados; reproyectar la fila desde la fuente no tiene ese problema.
- **Proyección sincrónica dentro de la transacción del publicador.** Acoplaría la acción de cada módulo a la proyección de Stock (si la proyección falla, falla una venta). Asíncrona con red de seguridad es más robusta, y las reglas no dependen de ella.
- **Precio dentro de la proyección.** Invierte la dependencia Ventas → Stock y obliga a reproyectar ante cada cambio de lista.

## Consecuencias

- El "¿lo tenés?" se contesta con una sola consulta indexada sobre una tabla que entra en memoria.
- Cada evento nuevo que cambie algo visible en el mostrador **tiene que** agregarse a la tabla del punto 2; `mostrador:verificar` detecta el olvido.
- La importación inicial termina con `mostrador:reconstruir`.
- El criterio §12.1 queda con números verificables por QA, no con "anda rápido".
