# Aval Autopartes — backend (API)

API REST del sistema de trazabilidad de Aval Autopartes (desarmadero). Laravel 13 · PHP 8.3 · MySQL 8 · Redis · Sanctum (SPA con cookie) · Resend · Supervisord. Lo consume la SPA React (`avalautoparts_frontend`, `http://localhost:5173` en local).

Documentación del proyecto: `docs/` (arquitectura, ADRs, historias, QA, seguridad, deploy). Fuente de verdad del negocio: el documento del sistema v2.1 en el repo de documentación (`C:\NexoSmart\Projects\avalautoparts\docs\sdr\sdr-final.md`).

## Cómo correr

```bash
composer install
cp .env.example .env        # y ajustar a local (ver "Entorno local")
php artisan key:generate
php artisan migrate
php artisan serve           # http://127.0.0.1:8000  →  GET / = {"status":"ok"}
```

### Entorno local

- MySQL de Laragon en `127.0.0.1:3306`, usuario `root` sin contraseña. Bases: **`avalautoparts`** (desarrollo) y **`avalautoparts_testing`** (tests). Se crean con `CREATE DATABASE IF NOT EXISTS ... CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`.
- **Redis no corre en las máquinas de dev**: el `.env` local usa `CACHE_STORE=file`, `CACHE_LIMITER=file`, `QUEUE_CONNECTION=database`, `SESSION_DRIVER=database`. Producción usa Redis para todo eso (`.env.example` es la plantilla de producción).
- Mail en local: `MAIL_MAILER=log` (queda en `storage/logs`). Para probar Resend: `MAIL_MAILER=resend` + `RESEND_API_KEY`.
- Colas en local: `php artisan queue:work --queue=default,mail` cuando haga falta.

## Cómo testear

```bash
composer lint       # Pint --test (estilo + declare(strict_types=1))
composer lint:fix   # Pint arreglando
composer analyse    # Larastan nivel 8
composer test       # Pest (= php artisan test)
composer test:grupos  # la suite entera en 3 grupos a la vez, cada uno con su base; otra línea: TEST_GRUPOS_PREFIJO=b composer test:grupos
php artisan test --testsuite=Architecture   # solo las reglas de arquitectura
```

- 🔴 **Los tests corren contra `avalautoparts_testing`, nunca contra la de desarrollo.** `RefreshDatabase` la vacía. `phpunit.xml` lo fuerza y `tests/TestCase.php` aborta si la base configurada no termina en `_testing`.
- 🔴 **Nunca dropear una base** (ni la de tests) para "limpiar": la suite ya refresca las tablas sola. Tampoco correr `--env=testing` a mano contra artisan (en este repo no hay `.env.testing`: caería sobre la base de desarrollo).
- Dos corridas de la suite a la vez comparten `avalautoparts_testing` y se pisan: una por vez (o `--parallel`, que crea copias `_test_N`).
- En tests: cache/limiter/sesión `array`, cola `sync`, mail `array` → no dependen de Redis.
- Una suite verde con **0 assertions** no prueba nada: mirá el conteo.
- 🔴 **Módulo terminado = probado con los 12 usuarios**, uno por uno, en todo lo que hace: lo permitido se hace de verdad y lo prohibido no se ve ni lo acepta el backend. Desde el repo del front: `npm run puerta -- --modulo=<modulo>` (máximo 4 runners) → `docs/qa/puertas/<modulo>.md`. Lo esperado sale de los documentos, nunca del código ni de la base, y no se cambia para que pase; "sin probar" no es verde. Regla completa: `docs/qa/plan-de-pruebas.md` §4.11.
- Los tests son la especificación: el nombre dice la regla (`it('no asigna una oblea ya asignada a otra pieza')`).

## Estructura

```
app/
├── Modules/<Modulo>/          14 módulos del Anexo A (ADR-002)
│   ├── Contracts/             interfaz pública (interfaces + DTOs readonly) — lo único importable desde otro módulo
│   ├── Events/                eventos de dominio que publica — también públicos
│   ├── Http/                  controllers delgados, FormRequests, Resources, routes.php
│   ├── Application/           Actions (un caso de uso por clase), DTOs, Queries
│   ├── Domain/                Models, Enums, VOs, States, Strategies, Rules puras, puertos
│   ├── Infrastructure/        implementaciones de Contracts/puertos, adapters (ARCA, PDF, storage), Listeners
│   ├── Database/              Migrations (se cargan solas), Seeders, Factories
│   ├── Providers/             <Modulo>ServiceProvider (se descubre solo)
│   └── README.md              qué cubre y qué sección del documento
├── Shared/                    shared kernel mínimo (cambiarlo requiere ADR)
│   ├── Http/                  ApiResponse, middleware de seguridad, controller de la raíz
│   ├── Exceptions/            ApiExceptionRenderer (toda excepción → { data, message, errors })
│   ├── Modules/               descubrimiento y provider base de módulos
│   ├── Mail/                  QueuedMailable (base obligatoria de todo mail)
│   └── Supervisor/            generación de los .conf de Supervisord
└── Console/Commands/          supervisor:sync
tests/
├── Architecture/              reglas de capas y límites entre módulos (Pest arch)
├── Modules/<Modulo>/{Unit,Feature}
├── Feature/  Unit/            infraestructura transversal
└── Fixtures/                  módulo de prueba (Demo) — solo datos ficticios
```

Módulos: Casos (6.1) · Tramites (6.3) · Predio (6.2) · Stock (6.4) · Ordenes (6.5) · Ventas (6.6) · Facturacion (6.7) · Posventa (6.8) · Libros (6.9) · Panel (6.10) · Casos08 (6.11) · Identidad (§5) · Avisos (transversal) · Importacion (§10).

### Capas: dependencias solo hacia adentro

`Http → Application → Domain`; `Infrastructure` implementa los puertos de `Domain` y los `Contracts`. `Domain` no usa `Illuminate\Http` ni facades; `Application` no usa `Http`. Un módulo solo importa `Contracts` y `Events` de otro, nunca sus tablas. Lo hacen cumplir `tests/Architecture/*` en cada corrida (detalle en ADR-002 y ADR-003).

### Crear un módulo nuevo

Carpeta `app/Modules/<Modulo>/` con las capas, `Providers/<Modulo>ServiceProvider.php` extendiendo `App\Shared\Modules\ModuleServiceProvider`, `README.md`, y agregarlo a `tests/Architecture/modules.php`. No hay registro manual del provider.

## Convenciones de la API

- Prefijo **`/api/v1`**. Las rutas de cada módulo van en `Http/routes.php` (se montan solas con el grupo `api`: throttle + Sanctum stateful).
- Respuesta siempre `{ data, message, errors }` con `App\Shared\Http\Responses\ApiResponse` (`success`, `created`, `paginated`, `error`). Listados paginados por defecto (`ApiResponse::perPage($request)`, 25 / máx. 100, configurable) con `meta`.
- Errores: los arma `ApiExceptionRenderer` (422 con `errors` por campo, 401, 403 con el motivo, 404, 405, 419, 429, 500 genérico). **Fuera de local nunca hay traza ni mensaje interno.** 🔴 Nunca un `catch` genérico que se trague el mensaje: capturá el tipo concreto o dejá que suba.
- Autenticación: Sanctum SPA con cookie (`/sanctum/csrf-cookie` + `X-XSRF-TOKEN`). El login es del módulo Identidad.
- Mail: todo Mailable extiende `App\Shared\Mail\QueuedMailable` (cola `mail`, 1/s, remitente noreply + reply-to real). Nunca `Mail::send()` crudo.
- Procesos de fondo: Supervisord, nunca crontab. Programas en `config/supervisor.php`; `php artisan supervisor:sync` escribe los `.conf` y recarga. Tareas programadas: en `routes/console.php` o en el provider del módulo.
- Todo lo de negocio (montos, plazos, topes) es **configuración / parámetro**, nunca un número en el código.

## Nombres: ADR-001

Sustantivos del dominio en español del cliente, sin tildes y `ñ → ni` (`Caso`, `Oblea`, `Senia`, `OrdenDesarme`); lo técnico en inglés (`RegisterCasoAction`, `ObleaRepository`, `findByRp()`). Tablas snake_case plural en español (`casos`, `ordenes_desarme`). Glosario completo: `docs/adr/ADR-001-glosario.md`. Sustantivo nuevo → se agrega al glosario en el mismo PR.

## 🔴 Datos

- **Nunca** CUIT, DNI, domicilios, patentes/dominios, números de motor o chasis ni series de obleas **reales** en código, seeders, fixtures, tests, logs, commits ni issues. Datos ficticios que se vean ficticios.
- Archivos del cliente: solo en `referencias-locales/` (gitignored) o en el repo de documentación. Nunca se commitean.
- `.env` y `.claude/bug-report.json` siempre gitignored.

## Git

- Conventional commits **en inglés** (`feat:`, `fix:`, `refactor:`, `test:`, `docs:`, `chore:`).
- Una rama por historia o módulo, PR a `main` con CI verde (Pint, Larastan, Pest) y revisión del Tech Lead (`CONTRIBUTING.md`).
- Se pushea al terminar cada paso. Las ramas se borran después del merge.
- Ante cada corrección de Juani: lección en `tasks/lessons.md`.

## Deploy

Ver `docs/deploy.md` (entornos, variables, pasos, checklist y rollback).

## Infra /bug-report (obligatoria en NexoSmart)

- `GET /api/health` (sin auth; 200 / 503 `degraded`) y `GET /api/errors` (token `ERRORS_TOKEN`, Bearer o `?token=`; 10 intentos fallidos → baneo 24 h). Rutas fuera de `/api/v1` porque el contrato es fijo (`~/.claude/bug-reporting-autofixing/spec/error-endpoint-spec.md`).
- `App\Shared\Exceptions\ErrorLogReporter` escribe cada error de servidor en el canal diario `errors` (`storage/logs/errors-AAAA-MM-DD.log`); los 4xx del cliente no se registran.
- 🔴 El input se loguea **redactado** (`config/security.php` → `log_redacted_keys`: CUIT, DNI, dominio, teléfono, motor, chasis, claves…). Un dato personal nuevo en un request → sumar su clave ahí.
- `.claude/bug-report.json` (gitignored) tiene `production_url` vacío hasta que haya servidor. Antes de cerrar una sesión que tocó backend: `/bug-report` (sync → fix).
