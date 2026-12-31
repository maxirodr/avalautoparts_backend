# Módulo `Tramites`

**De qué se ocupa:** Las dos bajas (física 04D y digital IPV), el stock de obleas por número, los semáforos y la alarma de los 365 días.

**Sección del documento del sistema (v2.1):** 6.3

Arquitectura: `docs/arquitectura.md` §4, ADR-002 (límites del módulo) y ADR-003 (capas). Nombres: ADR-001.

## Estructura

| Carpeta | Qué va | Visibilidad |
|---|---|---|
| `Contracts/` | Interfaces chicas (una por capacidad) + DTOs de lectura `readonly`. Nunca modelos Eloquent. | **pública** |
| `Events/` | Eventos de dominio que publica el módulo. | **pública** |
| `Http/` | Controllers delgados, FormRequests, API Resources. Rutas en `Http/routes.php`: se montan solas bajo `/api/v1` con el grupo `api`; usar prefijo `tramites/...`. | privada |
| `Application/` | Actions (un caso de uso por clase, `execute(DTO, Actor)`), DTOs, Queries (query objects). | privada |
| `Domain/` | Models, Enums, Value Objects, States, Strategies, Rules puras, excepciones, puertos. Sin `Illuminate\Http` ni facades. | privada |
| `Infrastructure/` | Implementaciones de Contracts y puertos, adapters externos, Repositories (solo si hacen falta), Listeners. | privada |
| `Database/` | `Migrations/` (se cargan solas), `Seeders/`, `Factories/` del módulo. Solo datos ficticios. | privada |
| `Providers/` | `TramitesServiceProvider`: se descubre solo; bindings, listeners y scheduler del módulo. | privada |

Dependencias solo hacia adentro: `Http → Application → Domain`; `Infrastructure` implementa puertos de `Domain` / `Contracts`. Otro módulo solo importa `Contracts` y `Events` de este, nunca sus tablas. Lo verifican `tests/Architecture/*`.

Tests del módulo: `tests/Modules/Tramites/{Unit,Feature}`, con nombres que digan la regla.

## Reglas del módulo

### La baja ante el ente (E1-TRA-02 y 04, §6.3)

- **Un trámite por caso 04D o IPV**: nace solo con el alta (`CasoRegistrado`, sync), en rojo y con las piezas recuperables que se pidieron. El 04C, el 04CAM y el 08 no llevan.
- **El 08 que vuelve a la baja** (`CasoVolvioALaBaja`, sync): lo decide supervisión y queda en `GET por-definir`, con un aviso a administración, que elige 04D o IPV (`POST por-definir/{caso}`). Recién ahí nace el trámite, sabiendo si el vehículo ya había llegado (`Casos\Contracts\ViajeDelVehiculo`).
- **Recorrido** (`TramiteEstado`): armando → lista congelada → enviado → finalizado, o rechazado → armando otra vez, con lo ya cargado. El semáforo (rojo, blanco, azul) es una columna generada. Cada paso queda en `tramites_estados_historial`.
- **No se envía sin la documentación en Bahía Blanca.** Enviar presenta la lista si todavía se estaba armando.
- **La lista es una declaración jurada**: queda quién la presentó y cuándo, y congelada no se toca. Solo entran piezas que se piden hoy y que le corresponden al tipo de vehículo. Sin el número grabado no se avanza (también lo impide la base).
- **`TramiteDeCaso::aptitud`**: apto = finalizado (DN-25).
- Eventos (después del commit): `TramiteEnviado`, `TramiteFinalizado` (Stock habilita las piezas autorizadas; Casos anota el movimiento), `TramiteRechazado`, `ObleaAsignada` (mostrador).

### El seguimiento (E1-TRA-03, 07, 08, 09 y 10, §6.3)

- **Bandeja** (`GET bandeja?cola=`): por enviar y esperando aprobación son los pasos del trámite; por vencer, finalizar, en camino y puede esperar son un reparto de los que no están finalizados, cada uno en una sola cola y con esa precedencia. Dónde está el vehículo es una copia que mantiene `SeguirAlVehiculo`. El caso anulado sale y, si se deshace la anulación, vuelve.
- **Fin de trámite y alarma**: la fecha se carga a mano o con el listado del día (`POST fechas-fin`, xlsx o csv), que responde renglón por renglón y nunca pisa una fecha distinta. `tramites:avisar-vencimientos` (todos los días) avisa una vez por umbral.
- **Reiterativo** (DN-34): `tramites:detectar-reiterativos` (lunes a viernes) propone reenviar los 04D sin aprobación; no manda nada. Cuando una persona confirma, sale por la cola `mail` a la casilla del trámite (`correo_registro`) la última planilla firmada del caso, con el texto editable `reiterativo_baja` de Avisos. En `reenvios_tramite` queda quién confirmó, cuándo, la casilla y si salió; uno fallido se puede volver a confirmar. Confirmar dos veces manda uno solo. Lo que se manda por fuera se anota con `reenviado-por-fuera`. En la baja digital no hay.
- **Ingeniero**: el anexo se emite con las piezas con asterisco; el informe y la constancia firmados son papeles del caso. Si faltan, avisa (409) y deja seguir. No hay tabla `constancias_ingeniero`: alcanza con esos papeles y la fecha de emisión en el trámite.
- **Pedido urgente** (`POST pedidos-urgentes`): uno abierto por persona y trámite; al finalizar o rechazar, le llega la respuesta a quien lo pidió.

**Solo lectura**: `tramites.consultar` (lectura, solo en el rol Solo lectura) abre todos los `GET` del módulo, con las mismas pantallas y sin los controles que cambian algo.

**Supervisión** sigue el trabajo con `tramites.seguir` (lectura, DN-49): la bandeja, cada trámite y sus planillas, los reiterativos, los 08 por definir y el stock y resumen de obleas. Las compras de obleas, no. `tramites.autorizar_excepcion` ya no abre ninguna consulta.

**Sin el anexo del ingeniero** presentar (o enviar) pide confirmar (409 `falta_anexo_ingeniero`); con `confirmar` sigue y deja `tramites.sin_anexo_ingeniero` en el registro de actividad, con quién y cuándo (DN-53).

### Obleas (§6.3; modelo de datos §7.2 y §9)

- **Una oblea es de una sola pieza para siempre.** Lo sostiene la base: UNIQUE sobre el número sin ceros, una vigente por pieza, y triggers que impiden cambiarle la pieza o borrarla. No hay ningún caso de uso para reasignar.
- Todo alta y movimiento pasa por `MovimientosDeObleas`, que deja la historia. Las lee el resto por `Contracts\ObleasDePiezas`.

| Método y ruta (`/api/v1/tramites`) | Permiso | Qué hace |
|---|---|---|
| `GET {uuid}` · `GET casos/{caso_uuid}` | gestionar, finalizar, importar, seguir o consultar | El trámite completo |
| `GET {uuid}/piezas-posibles` (también consultar) · `PUT {uuid}/piezas` `{ piezas: [{ pieza_uuid, numero_grabado? }] }` | gestionar | La lista, entera |
| `PUT {uuid}/circuito` `{ circuito }` | gestionar | `fisica_04d` o `digital_ipv`, antes de presentar |
| `POST {uuid}/documentacion-en-bahia` · `congelar-lista` · `enviar` · `rehacer` | gestionar | Los pasos |
| `POST {uuid}/finalizar` `{ aprobado_el? }` · `rechazar` `{ motivo }` | finalizar | Lo que contestó el ente |

#### El stock (E1-TRA-11 y 15)

- **Compra → llegadas**: la compra dice cuántas; cada llegada trae los números, uno por uno o la primera y la última de la serie. Entran todas o ninguna, y quedan disponibles.
- **Resumen** (`GET obleas/resumen`): compradas, llegadas, asignadas, bajas y disponibles por tipo. El nivel de reposición sale de los trámites y las piezas pedidas de los últimos meses (`tramites.obleas.meses_promedio_reposicion`); `tramites:controlar-obleas` avisa una vez por semana.
- **Perdida o dañada**: antes de asignar sale del stock y después se le adjunta la denuncia; ya asignada sigue siendo de su pieza y Stock la marca solo para venta directa (`ObleaPerdida`).
- **No hay rutas para reasignar, duplicar, editar ni borrar**: hay un test que lo controla.
- **Para pegar** (`GET obleas/para-pegar`): en el 04D con la aprobación; en el IPV desde que se asigna. Registrar el pegado es de la Entrega 2.

### La planilla del ente (E1-TRA-05 y 06; ADR-009)

1. **Subir**: se lee en el momento, se controla que sea de este dominio y de este circuito (si no, se rechaza y no se guarda) y queda entre los papeles del caso (`planilla_ente`), lista para imprimir por `GET /archivos/{archivo_uuid}`. La abre también quien pega las obleas.
2. **Revisar** (`RevisionDePlanilla`, siempre contra lo que hay en ese momento): cada renglón queda listo, a revisar (lo resuelve una persona eligiendo la pieza, y puede dejar recordada esa manera de escribirla) o con error (número inválido, oblea de otra pieza, o que no está en el stock propio del IPV).
3. **Cargar**, todo o nada y solo con el trámite enviado: la pieza queda con documentación, autorizada y con su oblea; la declarada que no vino se destilda; la ficha se completa donde estaba vacía. Con renglones sin resolver responde 409 y pide `confirmar`. Repetirlo solo suma lo que falta.

Tramites no depende de Stock: le pide las piezas por `Contracts\PiezasDelEnte`, que implementa Stock.

| Método y ruta (`/api/v1/tramites`) | Permiso | Qué hace |
|---|---|---|
| `GET {uuid}/planillas` | gestionar, importar, stock.pegar_oblea, seguir o consultar | Las planillas del trámite, la última primero |
| `POST {uuid}/planillas` (`archivo`, PDF) | importar | Sube y lee |
| `GET planillas/{uuid}` | importar o consultar | La previsualización, con `renglones[].grupo` y las diferencias con la ficha |
| `PUT planillas/{uuid}/renglones` `{ filas: [{ fila, pieza_uuid, recordar? }] }` | importar | Resuelve los que quedaron a revisar |
| `POST planillas/{uuid}/cargar` `{ confirmar? }` | importar | Carga las piezas con sus obleas |

### Catálogo de piezas (E1-TRA-01, §6.3)

- **Qué se pide, con fecha** (`GET catalogo`, `PUT catalogo/pedidas`): cada cambio es un período en `piezas_catalogo_vigencias` y rige de hoy en adelante; `activo` es la foto de hoy y `tramites:aplicar-catalogo` pone en marcha los programados. No toca listas armadas ni stock.
- `piezas_catalogo` + `pieza_catalogo_alias`. Lo carga `PiezasCatalogoSeeder` (idempotente, se corre en cada deploy: `docs/deploy.md` paso 4b) desde `Database/Seeders/data/piezas_catalogo_oficial.php`: 188 códigos del reverso del F04D, del Anexo 04D y del listado oficial IPV, con clase APC / C, asterisco (requiere constancia del ingeniero) y condición de entrega. Donde las fuentes no coinciden en la clase (1320, 1330) queda `null`.
- El seeder **nunca toca `activo`**: qué piezas pide Aval (hoy 111) lo administra Aval. Todas nacen inactivas.
- Lectura desde otros módulos: `Contracts\CatalogoPiezas` (`paraTipoVehiculo`, `porId`, `condicionDeEntrega`).

### Lectura de la planilla del ente (E1-TRA-05, ADR-009)

- `Application\Actions\ReadPlanillaEnteAction`: PDF → `LectorPdf` (poppler `pdftotext -bbox` + `pdfinfo`; `POPPLER_BIN_DIR`) → `SelectorParserPlanilla` (`ParserPlanilla04d`, `ParserPlanillaIpv`; un formato nuevo = un parser más, registrado en el provider) → `ArmarInformeLectura` con el `IndiceCatalogo`. No aplica nada: devuelve los renglones en tres grupos (listos / a revisar / con error) y los avisos.
- El número ↔ descripción se empareja **por posición** (`GrillaDosColumnas`), no por orden de lectura.
- `NumeroOblea` (shared kernel, `app/Shared/Obleas`): identidad sin ceros a la izquierda (D-186); un formato nuevo = una clase `FormatoOblea` + su registro en `FormatosOblea`.
- Correspondencia con el catálogo (`DescripcionPieza`): mayúsculas, sin tildes, sin espacios, el lado unificado (`IZQ.` = `IZQUIERDA`), con y sin la condición entre paréntesis, y los alias. **Sin coincidencia difusa**: una errata va "a revisar". Un carácter que el propio PDF marca como ilegible da una sugerencia que confirma una persona.
- Tests con planillas **ficticias** generadas (`tests/Fixtures/Tramites`). La tasa de lectura con los PDF reales se mide con una prueba local que no se commitea (`AVAL_PLANILLAS_REALES_DIR`).

### El inicio (C.0)

- `TramitesInicio` suma las pantallas de Trámites con los mismos permisos que piden sus consultas: la bandeja (gestionar, finalizar, importar, `seguir`, `consultar`), las obleas (`obleas`, `seguir`, `consultar`), el catálogo (`catalogo`, `consultar`), las obleas para pegar (`stock.pegar_oblea`) y el pedido urgente. Ninguna es donde abre alguien.
- `NumerosDeTramites`: a quien gestiona los trámites, los mismos números de su bandeja (por vencer, vehículos sin finalizar en el depósito y reiterativos por confirmar).

### El pase al histórico del caso (E2-STK-05, `docs/dudas.md` DN-130)

- `TramiteDeLasPiezasPorEloquent` implementa el puerto `Casos\Contracts\TramiteDeLasPiezas`: le contesta a Casos si el trámite de las piezas de un vehículo sigue sin finalizar. Casos escucha `TramiteFinalizado` para volver a evaluar el pase al histórico del vehículo ya compactado.
