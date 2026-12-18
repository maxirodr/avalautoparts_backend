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
