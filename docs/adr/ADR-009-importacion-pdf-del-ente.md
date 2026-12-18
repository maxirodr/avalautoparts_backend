# ADR-009 — Importación de la planilla PDF del ente y formatos de oblea

- **Estado:** propuesto (Sprint 0, 18-dic-2026) — pendiente de aprobación de Juani.
- **Rol que lo firma:** CTO / Arquitecto (con el Analista funcional de Tramites).
- **Fuentes:** documento del sistema v2.1 §6.3 ("se sube el PDF, aunque venga en varias hojas, y el sistema lee los códigos y carga las piezas solo"; "valida que cada oblea sea la que el ente le asignó a esa pieza"; los formatos conviven y "si mañana aparece otro formato, se agrega sin rehacer nada"; stock de obleas por número; constancia del ingeniero; condición de entrega), §9 (la lectura de la patente de la planilla **escaneada** se evalúa aparte), §11 (Entrega 1: "se sube el PDF de una planilla ya tramitada y las piezas quedan cargadas solas"); D-304; D-186 (el ente consulta la oblea "sin los ceros a la izquierda"); D-195 (qué muestra el QR al escanearlo); prompt §6 ("obleas con cinco grafías distintas del mismo número"; ojo: las "cinco maneras" de §5.3 del análisis de entregables son del **nombre** de la pieza; las variantes del **número** están en el punto 3).
- **Material real leído** (no se copian aquí números de oblea, dominios ni CUIT):
  - `C:\NexoSmart\Projects\avalautoparts\docs\referencias\2026-08-19-planillas-dnrpa\analisis-planillas-dnrpa.md`
  - `C:\NexoSmart\Projects\avalautoparts\docs\referencias\2026-08-31-anexo-04d-rudac\analisis-anexo-04d.md`
  - `C:\NexoSmart\Projects\avalautoparts\docs\referencias\2026-08-31-fotos-obleas\analisis-fotos-obleas.md`

## Contexto

Lo que dice el material real sobre las planillas del ente:

| | Baja física (04D) | Baja digital (IPV) |
|---|---|---|
| Título | "Planilla de individualización de autopartes autorizadas" | "Listado de piezas recuperadas" |
| Encabezado | n.º de certificado de baja, n.º de control del 04D, dominio | n.º de trámite y fecha, dominio, razón social y CUIT del desarmadero, y el bloque **datos del automotor** (marca, tipo, modelo, año, motor y chasis con sus marcas) |
| Tabla | **dos columnas**; cada pieza se lee **descripción → número** | **dos columnas**; cada pieza se lee **número → descripción** |
| Número | **10 dígitos** | **2 letras + 8 dígitos** |
| Piezas en los ejemplares | 30 | 86 |

- Son **PDF de texto seleccionable**, no imágenes: `pdftotext` los leyó bien en el análisis.
- Cada planilla es **la autorización de un vehículo**: los números forman un **bloque contiguo**, pero **el orden impreso no es el orden de asignación** (en el IPV hay números del final del bloque intercalados alfabéticamente). El mapeo número ↔ pieza **se lee de la planilla**, no se deduce.
- Las descripciones del ente traen **condiciones normativas entre paréntesis** ("sin la traba", "no se permite despiezado") y **no coinciden letra por letra** con el catálogo oficial (p. ej. un nombre con "de agua" en uno y sin él en otro).
- Conviven **tres formatos de oblea**: **histórica** (8 dígitos, código de barras), **etiqueta del 04D** (10 dígitos) y **nueva** (2 letras + 8 dígitos, QR), esta última en versión provisoria y definitiva.
- **Histórica y etiqueta del 04D son el mismo número con distinta cantidad de ceros**: la histórica impresa tiene 8 dígitos y empieza con cero, la planilla del 04D lista la misma serie con 10, y la factura escribe el "RUDAC" con las cifras significativas (~7). El propio ente consulta la oblea "sin los ceros a la izquierda" (D-186).
- El QR de las nuevas, al escanearlo, muestra **de qué vehículo salió, su color y su patente** (D-195): es un dato o enlace del ente, no solo el número. El número está impreso en la oblea.
- Distinto de esto es el **formulario firmado y escaneado** (imagen): leerle la patente es un control que se evalúa en la Entrega 1 y queda fuera si no alcanza precisión (§9). Este ADR no lo cubre.

## Decisión

### 1. Extracción: `pdftotext` de poppler, con coordenadas

- Se usa **poppler-utils** (`pdftotext`), invocado con `Symfony\Component\Process` (argumentos como array, sin shell), timeout de 30 s, en la cola `importacion`.
- Modo **`-bbox`** (implementado así; `-bbox-layout` agrega bloques que no hacen falta): devuelve cada palabra con su página y sus coordenadas. Con eso se arman **filas** (por la coordenada vertical) y **columnas** (por la horizontal), de manera determinística: la tabla a dos columnas deja de depender del orden de lectura, y una descripción que ocupa dos renglones se une con su número por posición. Las varias hojas se procesan en orden de página.
- Validaciones de entrada (borde, ADR-003): MIME `application/pdf` por contenido, máximo 10 MB, máximo 20 páginas, PDF con texto (si `pdftotext` no devuelve palabras, es un escaneo: se rechaza con "esta planilla es una imagen; subí el PDF que entrega el ente").
- Puerto `LectorPdf` en el dominio de Tramites; `PopplerLectorPdf` en Infrastructure. El parser trabaja sobre la estructura de palabras con coordenadas, no sobre el binario.

### 2. Un parser por formato de planilla (Strategy)

```php
interface ParserPlanillaEnte
{
    public function reconoce(DocumentoPdf $documento): bool;      // por el título y la forma del encabezado
    public function leer(DocumentoPdf $documento): PlanillaLeida;  // encabezado + renglones (descripción, número)
}
```

- `ParserPlanilla04d` (descripción → número; encabezado con certificado y control) y `ParserPlanillaIpv` (número → descripción; encabezado con trámite, fecha y datos del automotor).
- Un `SelectorParserPlanilla` prueba los registrados (por tag del contenedor). **Si el ente cambia el formato, se agrega un parser**, no se tocan los existentes. Si ninguno reconoce el documento, se rechaza con un mensaje claro y el archivo queda guardado para análisis.
- `PlanillaLeida` es un DTO del dominio: encabezado (identificadores del trámite, dominio y, en IPV, datos del automotor) + lista de `RenglonPlanilla(descripcionOriginal, numeroOriginal, pagina)`.

### 3. Formatos de oblea: value object con estrategias

`NumeroOblea` (shared kernel) — inmutable, **siempre normalizado**:

```php
NumeroOblea::parse(string $leido): NumeroOblea   // lanza FormatoObleaDesconocido
$numero->valor();      // forma normalizada con sus ceros: lo que se muestra e imprime
$numero->identidad();  // sin ceros a la izquierda: lo que se indexa como único y se compara
$numero->formato();    // FormatoOblea (Historica, Etiqueta04d, Nueva, …)
$a->esLaMismaQue($b);  // compara identidades
```

- **Normalización común** (las variantes de escritura del mismo número): mayúsculas, sin espacios, guiones, puntos, barras ni guiones bajos, sin caracteres invisibles, y sin los prefijos `RUDAC` / `N°` / `NRO` ni los paréntesis.
- **Identidad sin ceros a la izquierda.** Los ceros se conservan en `valor()` para mostrar, pero **no forman parte de la identidad**: `01234567` (histórica), `0001234567` (planilla del 04D) y `1234567` (factura) son la misma oblea, que es como la identifica el ente (D-186). El formato `AA`+8 tiene letras y no puede chocar con los numéricos. Si la unicidad fuera sobre la forma con ceros, la misma oblea física entraría dos veces (por la migración con 8 dígitos y por la planilla con 10) y la base no podría hacer cumplir D-304.
- **Estrategias por formato** (`FormatoOblea`, una clase por formato, registradas por tag):

| Estrategia | Patrón canónico | Origen |
|---|---|---|
| `FormatoHistorico` | 8 dígitos | oblea histórica, código de barras |
| `FormatoEtiqueta04d` | 10 dígitos | planilla del 04D |
| `FormatoNuevo` | 2 letras + 8 dígitos | IPV, provisoria y definitiva, QR |

  Cada estrategia sabe `coincide(string): bool` y `extraerDeCodigoEscaneado(string): ?string`. El QR de las nuevas trae datos del vehículo (D-195): el lector **extrae el número `AA`+8 del contenido escaneado**; si no lo encuentra, se tipea (está impreso en la oblea). El código de barras de la histórica trae el número de 8 dígitos. Un formato nuevo = una clase nueva + su registro + sus tests; nada más cambia.
- Se guarda siempre `numero_sin_ceros` (la identidad, **`UNIQUE`**), `numero` (la forma con ceros, para mostrar; no única), `formato`, `numero_leido` (el número como vino) y `codigo_escaneado` (el contenido crudo del QR o del código de barras, para auditoría). Detalle en `modelo-datos.md` §9.
- La **provisoria vs. definitiva** no es un formato distinto (mismo patrón): es un atributo de la oblea (`TipoOblea`, ADR-001), y su manejo dentro del stock lo termina de definir el cliente (§8). Valor inicial: una oblea vigente por pieza; la definitiva se suma a la misma pieza y la provisoria queda ligada a ella, marcada como reemplazada. Nunca pasa a otra pieza.

### 4. Del PDF al sistema: leer → validar → previsualizar → confirmar

**Leer** (job): extracción + parser → `PlanillaLeida`, guardada como `planillas_ente` (archivo + resultado de la lectura). Nada se aplica todavía.

**Validar** (reglas puras de Tramites, cada una con su código):

| Regla | Qué verifica | Si falla |
|---|---|---|
| dominio | el dominio del encabezado es el del caso | bloquea (no es la planilla de este vehículo) |
| circuito | 04D en un caso de baja física, IPV en uno de baja digital | bloquea |
| formato | cada número parsea con `NumeroOblea` y todos son del mismo formato | bloquea el renglón |
| bloque | los números forman un bloque contiguo sin repetidos | aviso (no bloquea: el ente es la fuente) |
| unicidad | ningún número, comparado por su **identidad sin ceros**, ya pertenece a **otra** pieza del sistema (invariante 2, D-304). Dos filas que coinciden sin ceros son la misma oblea física: nunca se fusionan solas | bloquea el renglón |
| stock propio (IPV) | cada número existe en el **stock de obleas** comprado, disponible y del tipo correcto | bloquea el renglón |
| catálogo | la descripción corresponde a una `PiezaCatalogo` activa (ver punto 5) | renglón "a revisar", no se descarta |
| contra lo declarado | lo que trae la planilla vs. las piezas recuperables declaradas en el caso | marca diferencias: lo declarado que no vino se destilda (§6.3, baja digital); lo que vino sin declarar queda "a revisar" |
| ingeniero | piezas con asterisco sin constancia del ingeniero cargada | aviso al registrar (§6.3) |

**Previsualizar**: pantalla con los renglones en tres grupos (listos / a revisar / con error), en el orden de la planilla. Administración resuelve los "a revisar" eligiendo la pieza del catálogo (y puede guardar esa correspondencia como alias, punto 5).

**Confirmar** (Action `ApplyPlanillaEnteAction`, una transacción, `Idempotency-Key`):
- Por cada renglón listo: confirma la pieza **sugerida** correspondiente del caso (o la crea si no estaba propuesta), la marca **con documentación**, y **liga el número a esa pieza** (`Oblea::asignarA`, invariante 2). En el 04D las obleas nacen con la planilla (las emite el ente); en el IPV salen del stock propio y se descuentan (§6.3).
- Copia al trámite el certificado de baja y el número de control (04D) o el número de trámite (IPV), y al caso los datos del automotor del IPV que estuvieran vacíos (sin pisar lo cargado: las diferencias se muestran).
- Publica `PlanillaImportada` y un `ObleaAsignada` por renglón (proyección del mostrador, avisos).
- La planilla queda **guardada en la ficha** lista para imprimir como planilla de individualización (§6.3).
- **Reimportar la misma planilla** (mismo `sha256`) devuelve el resultado anterior. Reimportar una **corregida** solo puede agregar o completar; nunca reasigna un número ya ligado a otra pieza.

### 5. Correspondencia descripción del ente ↔ catálogo

- Normalización de la descripción (mayúsculas, sin tildes, sin espacios dobles) y separación de la **condición entre paréntesis**, que se guarda como `condicion_entrega` de la pieza (el desarmador la ve en la orden, §6.5).
- Búsqueda exacta contra el nombre del catálogo y contra la tabla **`pieza_catalogo_alias`** (alias → `pieza_catalogo_id`), que administración amplía desde la previsualización. Sin coincidencia difusa automática: una pieza equivocada es una declaración jurada equivocada (§6.3). La sugerencia por similitud se muestra, pero la elige una persona.

### 5 bis. Validación oblea ↔ pieza al pegarla (depósito)

Cuando el depósito pega la oblea y la **escanea** (QR o código de barras, §4), `ObleasDePieza::validarObleaParaPieza(pieza, NumeroOblea)` compara (por identidad, sin ceros) contra el número que la planilla le asignó **a esa pieza**, y guarda el contenido crudo del escaneo en el historial de la oblea. Si no coincide: **bloquea** y muestra a qué pieza pertenece ese número ("esta oblea es la del capot de este mismo vehículo"). Así se cumple "a cada pieza le corresponde su número" en el momento físico, sin depender de que alguien lo tipee bien. Requiere conexión (ADR-006 §2).

### 6. Tests

- **Unit** de `NumeroOblea` con todas las grafías conocidas por formato y casos inválidos; de cada `FormatoOblea`; de cada regla de validación.
- **Parsers** contra **fixtures sintéticos** con la misma estructura que las planillas reales (generados por un script del repo, con números, dominios y CUIT inventados y que se ven como tales): dos columnas, varias hojas, descripciones en dos renglones, números fuera de orden, condición entre paréntesis.
- **Golden test local** contra las planillas reales, que **nunca entran al repo**: se corre a mano apuntando a copias locales fuera del repositorio (`AVAL_PLANILLAS_REALES_DIR`), y el test se saltea si la variable no está. Es lo que demuestra que los fixtures sintéticos se parecen a la realidad (una suite verde solo con fixtures propios no prueba nada, prompt §6).

## Alternativas descartadas

- **Librería PHP de lectura de PDF** (`smalot/pdfparser` y similares). Más lenta, peor con tablas a dos columnas y sin coordenadas confiables; el análisis ya mostró que poppler lee bien estos documentos.
- **`pdftotext -layout` + expresiones regulares.** Funciona con el ejemplar, pero el emparejamiento por orden de lectura se rompe con una descripción que salta de renglón o un cambio mínimo de márgenes. Las coordenadas lo hacen robusto.
- **OCR.** Las planillas del ente son texto; OCR solo agrega errores. (El control sobre el formulario escaneado es otro tema y está en evaluación, §9.)
- **Una sola máscara de oblea.** El material muestra tres formatos; cada uno se reconoce por su estrategia.
- **Unicidad sobre la forma con ceros.** La misma oblea llega con 8, con 10 y sin ceros; con el `UNIQUE` sobre la forma con ceros entraría dos veces. Los ceros se conservan solo para mostrar.
- **Coincidencia difusa automática con el catálogo.** Una declaración jurada no se completa por aproximación.

## Consecuencias

- "Se sube el PDF y las piezas quedan cargadas solas" (§11, Entrega 1) se cumple con una previsualización que muestra lo que no cerró, en vez de cargar mal en silencio.
- Un formato nuevo de planilla o de oblea es una clase nueva con sus tests.
- 🟡 **Requiere OK de Juani / DevOps:** instalar **poppler-utils** en los servidores (paquete del sistema operativo, sin costo) — es una dependencia nueva del entorno, fuera de PHP.
- Resueltos en `docs/dudas.md`: qué codifica el QR (datos del vehículo; se extrae el número, D-195) y los ceros a la izquierda (identidad sin ceros, D-186). Queda para §8, sin frenar la construcción: el mecanismo del chequeo previo en la baja digital.
