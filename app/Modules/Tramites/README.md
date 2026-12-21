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
- **Recorrido** (`TramiteEstado`): armando → lista congelada → enviado → finalizado, o rechazado → armando otra vez, con lo ya cargado. El semáforo (rojo, blanco, azul) es una columna generada. Cada paso queda en `tramites_estados_historial`.
- **No se envía sin la documentación en Bahía Blanca.** Enviar presenta la lista si todavía se estaba armando.
- **La lista es una declaración jurada**: queda quién la presentó y cuándo, y congelada no se toca. Solo entran piezas que se piden hoy y que le corresponden al tipo de vehículo. Sin el número grabado no se avanza (también lo impide la base).
- **`TramiteDeCaso::aptitud`**: apto = finalizado (DN-25).
- Eventos (después del commit): `TramiteEnviado`, `TramiteFinalizado` (Stock habilita las piezas autorizadas; Casos anota el movimiento), `TramiteRechazado`, `ObleaAsignada` (mostrador).

### Obleas (§6.3; modelo de datos §7.2 y §9)

- **Una oblea es de una sola pieza para siempre.** Lo sostiene la base: UNIQUE sobre el número sin ceros, una vigente por pieza, y triggers que impiden cambiarle la pieza o borrarla. No hay ningún caso de uso para reasignar.
- Todo alta y movimiento pasa por `MovimientosDeObleas`, que deja la historia. Las lee el resto por `Contracts\ObleasDePiezas`.

| Método y ruta (`/api/v1/tramites`) | Permiso | Qué hace |
|---|---|---|
| `GET {uuid}` · `GET casos/{caso_uuid}` | gestionar, finalizar, importar o autorizar_excepcion | El trámite completo |
| `GET {uuid}/piezas-posibles` · `PUT {uuid}/piezas` `{ piezas: [{ pieza_uuid, numero_grabado? }] }` | gestionar | La lista, entera |
| `PUT {uuid}/circuito` `{ circuito }` | gestionar | `fisica_04d` o `digital_ipv`, antes de presentar |
| `POST {uuid}/documentacion-en-bahia` · `congelar-lista` · `enviar` · `rehacer` | gestionar | Los pasos |
| `POST {uuid}/finalizar` `{ aprobado_el? }` · `rechazar` `{ motivo }` | finalizar | Lo que contestó el ente |

### La planilla del ente (E1-TRA-05 y 06; ADR-009)

1. **Subir**: se lee en el momento, se controla que sea de este dominio y de este circuito (si no, se rechaza y no se guarda) y queda entre los papeles del caso (`planilla_ente`), lista para imprimir por `GET /archivos/{archivo_uuid}`. La abre también quien pega las obleas.
2. **Revisar** (`RevisionDePlanilla`, siempre contra lo que hay en ese momento): cada renglón queda listo, a revisar (lo resuelve una persona eligiendo la pieza, y puede dejar recordada esa manera de escribirla) o con error (número inválido, oblea de otra pieza, o que no está en el stock propio del IPV).
3. **Cargar**, todo o nada y solo con el trámite enviado: la pieza queda con documentación, autorizada y con su oblea; la declarada que no vino se destilda; la ficha se completa donde estaba vacía. Con renglones sin resolver responde 409 y pide `confirmar`. Repetirlo solo suma lo que falta.

Tramites no depende de Stock: le pide las piezas por `Contracts\PiezasDelEnte`, que implementa Stock.

| Método y ruta (`/api/v1/tramites`) | Permiso | Qué hace |
|---|---|---|
| `GET {uuid}/planillas` | gestionar, importar, autorizar_excepcion o stock.pegar_oblea | Las planillas del trámite, la última primero |
| `POST {uuid}/planillas` (`archivo`, PDF) | importar | Sube y lee |
| `GET planillas/{uuid}` | importar | La previsualización, con `renglones[].grupo` y las diferencias con la ficha |
| `PUT planillas/{uuid}/renglones` `{ filas: [{ fila, pieza_uuid, recordar? }] }` | importar | Resuelve los que quedaron a revisar |
| `POST planillas/{uuid}/cargar` `{ confirmar? }` | importar | Carga las piezas con sus obleas |

### Catálogo de piezas (E1-TRA-01, §6.3)

- `piezas_catalogo` + `pieza_catalogo_alias`. Lo carga `PiezasCatalogoSeeder` (idempotente, se corre en cada deploy: `docs/deploy.md` paso 4b) desde `Database/Seeders/data/piezas_catalogo_oficial.php`: 188 códigos del reverso del F04D, del Anexo 04D y del listado oficial IPV, con clase APC / C, asterisco (requiere constancia del ingeniero) y condición de entrega. Donde las fuentes no coinciden en la clase (1320, 1330) queda `null`.
- El seeder **nunca toca `activo`**: qué piezas pide Aval (hoy 111) lo administra Aval. Todas nacen inactivas.
- Lectura desde otros módulos: `Contracts\CatalogoPiezas` (`paraTipoVehiculo`, `porId`, `condicionDeEntrega`).

### Lectura de la planilla del ente (E1-TRA-05, ADR-009)

- `Application\Actions\ReadPlanillaEnteAction`: PDF → `LectorPdf` (poppler `pdftotext -bbox` + `pdfinfo`; `POPPLER_BIN_DIR`) → `SelectorParserPlanilla` (`ParserPlanilla04d`, `ParserPlanillaIpv`; un formato nuevo = un parser más, registrado en el provider) → `ArmarInformeLectura` con el `IndiceCatalogo`. No aplica nada: devuelve los renglones en tres grupos (listos / a revisar / con error) y los avisos.
- El número ↔ descripción se empareja **por posición** (`GrillaDosColumnas`), no por orden de lectura.
- `NumeroOblea` (shared kernel, `app/Shared/Obleas`): identidad sin ceros a la izquierda (D-186); un formato nuevo = una clase `FormatoOblea` + su registro en `FormatosOblea`.
- Correspondencia con el catálogo (`DescripcionPieza`): mayúsculas, sin tildes, sin espacios, el lado unificado (`IZQ.` = `IZQUIERDA`), con y sin la condición entre paréntesis, y los alias. **Sin coincidencia difusa**: una errata va "a revisar". Un carácter que el propio PDF marca como ilegible da una sugerencia que confirma una persona.
- Tests con planillas **ficticias** generadas (`tests/Fixtures/Tramites`). La tasa de lectura con los PDF reales se mide con una prueba local que no se commitea (`AVAL_PLANILLAS_REALES_DIR`).
