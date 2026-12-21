# Módulo `Casos`

**De qué se ocupa:** Alta del vehículo, RP, ficha, documentos, traslados, bateas, pagos y gastos del vehículo.

**Sección del documento del sistema (v2.1):** 6.1

Arquitectura: `docs/arquitectura.md` §4, ADR-002 (límites del módulo) y ADR-003 (capas). Nombres: ADR-001.

## Estructura

| Carpeta | Qué va | Visibilidad |
|---|---|---|
| `Contracts/` | Interfaces chicas (una por capacidad) + DTOs de lectura `readonly`. Nunca modelos Eloquent. | **pública** |
| `Events/` | Eventos de dominio que publica el módulo. | **pública** |
| `Http/` | Controllers delgados, FormRequests, API Resources. Rutas en `Http/routes.php`: se montan solas bajo `/api/v1` con el grupo `api`; usar prefijo `casos/...`. | privada |
| `Application/` | Actions (un caso de uso por clase, `execute(DTO, Actor)`), DTOs, Queries (query objects). | privada |
| `Domain/` | Models, Enums, Value Objects, States, Strategies, Rules puras, excepciones, puertos. Sin `Illuminate\Http` ni facades. | privada |
| `Infrastructure/` | Implementaciones de Contracts y puertos, adapters externos, Repositories (solo si hacen falta), Listeners. | privada |
| `Database/` | `Migrations/` (se cargan solas), `Seeders/`, `Factories/` del módulo. Solo datos ficticios. | privada |
| `Providers/` | `CasosServiceProvider`: se descubre solo; bindings, listeners y scheduler del módulo. | privada |

Dependencias solo hacia adentro: `Http → Application → Domain`; `Infrastructure` implementa puertos de `Domain` / `Contracts`. Otro módulo solo importa `Contracts` y `Events` de este, nunca sus tablas. Lo verifican `tests/Architecture/*`.

Tests del módulo: `tests/Modules/Casos/{Unit,Feature}`, con nombres que digan la regla.

## Reglas del módulo

- **El RP** (§6.1): correlativo, único de por vida, sin reinicio, y nunca se reutiliza ni si el caso se anula. Sale de la secuencia `rp` dentro de la transacción del alta. La base impide repetirlo, cambiarlo y borrar un caso.
- **Por identificar** (§6.2): el vehículo que llegó sin caso cargado no tiene RP; lo recibe cuando administración completa el alta.
- **04CAM** (§6.1): un solo caso y un solo RP, con dos formularios 04 (chasis y motor).
- **El 08** (§6.1, §6.11): no se desarma ni se compacta, salvo que se decida que vuelve al circuito de baja.
- **Piezas pedidas** (§6.2): se guardan por el uuid del catálogo, porque Casos no puede depender de Tramites.
- **Orden de traslado y carátula del legajo** (§6.1): el servidor entrega los datos y las imprime el navegador.

## Qué ofrece a los demás módulos

| Contract | Para qué |
|---|---|
| `CasoLookup` | Buscar el caso por id, uuid, RP, dominio o chasis |
| `RegistrarCasoPorIdentificar` | Registrar el vehículo que llegó sin caso cargado. Idempotente por uuid |
| `CasoBloqueos` | Si está complicado, anulado o si se puede desarmar. Lanza si el caso no existe |
| `PiezasPedidasDelCaso` | Qué piezas eligió administración en el alta |
| `DirectorioTramitadores`, `RegistroCompanias`, `RegistroTransportes`, `RegistroMarcasModelos` | Avisos y la migración |
