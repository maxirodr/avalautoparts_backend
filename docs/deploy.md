# Deploy — backend Aval Autopartes

- **Dueño:** DevOps (Sprint 0, 18-dic-2026).
- **Alcance:** API Laravel (este repo). El front (SPA) tiene su propio deploy en su repo.
- **Fuentes:** `~/.claude/knowledge/backend-base.md` (estándar NexoSmart), `docs/arquitectura.md` §8, `docs/seguridad.md`.

## 1. Entornos

| | Local | Staging | Producción |
|---|---|---|---|
| Para qué | Desarrollo y tests | La puerta por módulo (§7 del prompt): QA y validación con Aval, **solo datos ficticios** | Uso real de Aval |
| Servidor | Máquina del dev (Laragon) | **Pendiente de decisión de Juani** (§6) | **Pendiente de decisión de Juani** (§6) |
| `APP_ENV` / `APP_DEBUG` | `local` / `true` | `staging` / `false` | `production` / `false` |
| Base | MySQL 8.4 local: `avalautoparts` (dev) y `avalautoparts_testing` (tests) | MySQL 8 propio de staging | MySQL 8 propio de producción |
| Cache / colas / sesión / rate limiter | `file` / `database` / `database` / `file` (Redis no corre en dev) | Redis | Redis |
| Mail | `log` | Resend (dominio de pruebas o lista blanca de destinatarios) | Resend |
| HTTPS | no | forzado | forzado |
| Procesos de fondo | `php artisan queue:work` a mano | Supervisord (`supervisor:sync`) | Supervisord (`supervisor:sync`) |

Nunca crontab: el scheduler corre como programa de Supervisord (`schedule:work`).

## 2. Variables de entorno

La plantilla completa es `.env.example` (valores de producción, sin secretos). Las que **hay que definir** en cada servidor:

| Variable | Qué es | Notas |
|---|---|---|
| `APP_KEY` | Clave de cifrado | `php artisan key:generate` **una sola vez** por entorno. Cambiarla invalida sesiones y datos cifrados. |
| `APP_URL` | URL pública de la API | Con `https://`. |
| `FORCE_HTTPS` | Redirige HTTP → HTTPS y genera URLs `https` | `true` en staging y producción. |
| `TRUSTED_PROXIES` | IP del proxy inverso / balanceador | Necesario para que Laravel vea el HTTPS y la IP real detrás de un proxy. |
| `DB_*` | Conexión MySQL | Usuario propio de la app, **no root**, con permisos solo sobre su base. |
| `REDIS_HOST` / `REDIS_PASSWORD` / `REDIS_PORT` | Redis | Cache, colas, sesión y rate limiter (`CACHE_STORE`, `QUEUE_CONNECTION`, `SESSION_DRIVER`, `CACHE_LIMITER` = `redis`). |
| `SESSION_DOMAIN` / `SESSION_SECURE_COOKIE` | Cookie de sesión del SPA | Dominio compartido entre API y front (p. ej. `.dominio`), `SESSION_SECURE_COOKIE=true`. |
| `SANCTUM_STATEFUL_DOMAINS` | Host(es) del front | Sin esquema: `app.dominio`. |
| `CORS_ALLOWED_ORIGINS` | Origen(es) del front | Con esquema: `https://app.dominio`. Nunca `*` (va con credenciales). |
| `RESEND_API_KEY` | Clave de Resend | Secreto. |
| `MAIL_FROM_ADDRESS` | Remitente | `noreply@<dominio verificado en Resend>`. |
| `MAIL_REPLY_TO_ADDRESS` | Casilla real donde Aval quiere recibir las respuestas | La define Aval. |
| `MAIL_CASILLAS_DE_PRUEBA` | Solo staging: casillas a las que se puede escribir de verdad, separadas por coma | Con `APP_ENV` distinto de `production`, cualquier otra casilla se rechaza y el envío queda como fallido. |
| `SUPERVISOR_CONFIG_PATH` | Dónde Supervisord incluye los `.conf` | Normalmente `/etc/supervisor/conf.d`. |
| `SUPERVISOR_USER` | Usuario que corre los workers | El dueño del código en el servidor. |
| `SUPERVISOR_PHP_BINARY` | PHP 8.3 del servidor | p. ej. `/usr/bin/php8.3`. |
| `ERRORS_TOKEN` | Token de `/errors` | Lo instala `/bug-report setup` (tarea del líder). |
| `POPPLER_BIN_DIR` | Carpeta de `pdftotext` y `pdfinfo` (ADR-009) | **Vacía** en Linux: `apt-get install poppler-utils` los deja en el PATH. Solo se define en Windows (carpeta `Library\bin` de un poppler portable, fuera del repo). |
| `TRAMITES_CODIGO_INSCRIPCION` | Código de inscripción de Aval, va al pie de la declaración de piezas (§6.3) | Lo da el cliente (DN-27). Dato real: solo en el `.env` del servidor. |

🔴 Los secretos (`APP_KEY`, `DB_PASSWORD`, `REDIS_PASSWORD`, `RESEND_API_KEY`, `ERRORS_TOKEN`) viven solo en el `.env` del servidor y en el gestor de secretos de NexoSmart. Nunca en el repo, en issues, en logs ni en mensajes.

## 3. Requisitos del servidor

- PHP **8.3** (CLI + FPM) con `pdo_mysql`, `mbstring`, `intl`, `bcmath`, `redis` (phpredis), `openssl`, `fileinfo`, `imagick` con HEIC (ADR-007: sin él las fotos se rechazan), `poppler-utils` (ADR-009).
- Composer 2.
- MySQL 8, `utf8mb4` / `utf8mb4_unicode_ci`, zona horaria del servidor UTC.
- Redis 7 con contraseña, escuchando solo en la red privada.
- Supervisord.
- Nginx (o equivalente) como proxy con TLS:
  - `server_tokens off;` y sin cabecera `Server` con versión (la app ya quita `X-Powered-By` y `Server` de PHP; la del servidor web se apaga ahí).
  - `expose_php = Off` en `php.ini`.
  - Redirección 80 → 443. Certificado TLS con renovación automática.
  - `root` apuntando a `public/`; nada fuera de `public/` es servible.
  - `client_max_body_size` acorde a las fotos y PDFs (ADR-007).

## 4. Deploy reproducible

Mismo procedimiento en staging y producción. Se despliega **un commit de `main` con CI verde**, nunca una copia de una máquina de dev.

```bash
cd /ruta/del/backend

# 0. Anotar el commit actual (para rollback)
git rev-parse HEAD > storage/app/deploy-previo.txt

# 1. Modo mantenimiento (responde 503 con el formato de la API)
php artisan down --retry=60

# 2. Código
git fetch origin && git checkout --detach <commit-de-main>

# 3. Dependencias de producción (lock exacto, sin dev)
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

# 4. Migraciones (backup previo: §8)
php artisan migrate --force

# 4b. DatabaseSeeder idempotente: ubicaciones, catálogo de permisos, parámetros, matriz inicial y
#     catálogo de piezas (no toca lo que administra Aval; sin factories ni Faker, corre con --no-dev)
php artisan db:seed --force

# 5. Cachés de configuración, rutas y eventos
php artisan optimize          # config:cache + route:cache + event:cache + view:cache

# 6. Procesos de fondo: regenerar los .conf de Supervisord y recargar
php artisan supervisor:sync

# 7. Reiniciar workers para que tomen el código nuevo (terminan el job actual y Supervisord los levanta)
php artisan queue:restart

# 8. Recargar PHP-FPM (opcache)
sudo systemctl reload php8.3-fpm

# 9. Salir de mantenimiento
php artisan up
```

Notas:

- `php artisan optimize` cachea la configuración: después de tocar el `.env` hay que volver a correrlo.
- `supervisor:sync` escribe un `.conf` por programa (colas `default`, `proyecciones`, `avisos`, `mail`, `facturacion`, `importacion`, `archivos` y el `scheduler`), borra los `.conf` propios que ya no existen y corre `supervisorctl reread` + `update`. Necesita permiso de escritura sobre `SUPERVISOR_CONFIG_PATH` y sobre `supervisorctl` (sudoers acotado a esos dos comandos para el usuario de deploy).
- Los permisos de `storage/` y `bootstrap/cache/` son del usuario que corre PHP-FPM y los workers.
- Un deploy que cambia una migración destructiva (borrar o renombrar columnas) se hace en dos pasos (expand / contract) en deploys distintos.

### Checklist de despliegue

- [ ] El commit está en `main` y la CI (Pint, Larastan, Pest) está verde.
- [ ] Backup de la base hecho y verificado (tamaño > 0, se puede listar) **antes** de migrar.
- [ ] Variables nuevas del `.env.example` agregadas al `.env` del servidor.
- [ ] `php artisan migrate --force` sin errores.
- [ ] `php artisan db:seed --force` del paso 4b corrido (permisos, parámetros y catálogo de piezas no llegan a producción de otra forma).
- [ ] `pdftotext -v` responde con el usuario de PHP-FPM y de los workers (lectura de la planilla del ente).
- [ ] `php artisan optimize` y `php artisan supervisor:sync` sin errores; `supervisorctl status` con todos los programas `RUNNING`.
- [ ] `php artisan queue:restart` ejecutado.
- [ ] Verificación con curl:
  - `curl -i https://<api>/` → `200 {"status":"ok"}`, sin `X-Powered-By` ni `Server` con versión.
  - `curl -i http://<api>/` → `301` a `https://`.
  - `curl -i https://<api>/api/v1/no-existe` → `404` con `{ data, message, errors }`.
  - `/health` → OK (una vez instalado por `/bug-report setup`).
- [ ] `/bug-report` sin errores nuevos después del deploy.
- [ ] Commit desplegado anotado en `docs/bitacora.md`.

## 5. Rollback

Cuándo: el deploy rompe un flujo crítico (venta, cobro, comprobante, mostrador) o `/errors` muestra errores nuevos que no se corrigen en minutos.

```bash
php artisan down --retry=60
git checkout --detach "$(cat storage/app/deploy-previo.txt)"
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
# Solo si el deploy fallido migró y la migración es reversible sin pérdida de datos:
php artisan migrate:rollback --step=<cantidad de migraciones del deploy> --force
php artisan optimize
php artisan supervisor:sync
php artisan queue:restart
sudo systemctl reload php8.3-fpm
php artisan up
```

### Checklist de rollback

- [ ] ¿El deploy fallido migró? Si la migración **borró datos**, no se hace `migrate:rollback`: se restaura el backup previo (§8) y se decide con Juani.
- [ ] Jobs en cola creados por el código nuevo: revisar `failed_jobs` después del rollback; reintentar solo si el código viejo los entiende.
- [ ] Verificación con curl (mismos tres pedidos del checklist de despliegue).
- [ ] Rollback anotado en `docs/bitacora.md` con la causa; el fix va por PR normal.

## 6. Servidores

| Entorno | Servidor | Estado |
|---|---|---|
| **Staging** | **Servidor 9 de NexoSmart** ("Clientes"), compartido con otros clientes de NexoSmart (decisión de Juani, 18-dic-2026) | **Andando** desde el 18-dic-2026 (ver 6.1) |
| **Producción** | A definir con Juani | Pendiente |

- **Acceso:** por SSH con la clave de NexoSmart y segundo factor (Duo). IP, puerto y claves **no van en este repo**: los tiene Juani y la configuración local del equipo. Un login por sesión de trabajo; cada login le avisa al dueño.
- Al ser un servidor **compartido**, Aval va aislado: usuario de sistema propio, base y usuario MySQL propios (sin privilegios de administración), prefijo de Redis `avalautoparts_staging:`, programas de Supervisord con prefijo `avalautoparts-` (los genera `supervisor:sync`), vhost propio. Nunca se tocan los otros sitios del servidor.

### 6.1 Staging (servidor 9) — montado el 18-dic-2026

| Qué | Valor |
|---|---|
| URL | **https://clientes.nexosmart.com.ar/aval/** (SPA) · API en `/aval/api/v1/` · `/aval/api/health` · `/aval/api/errors` · `/aval/sanctum/csrf-cookie` |
| TLS | Cloudflare termina TLS; nginx declara `HTTPS on` al pasar a PHP (`TRUSTED_PROXIES` vacío) |
| Sistema | Ubuntu 26.04, 4 vCPU, 8 GB RAM (compartido con otros clientes de NexoSmart) |
| Carpeta | `/var/www/clientes.nexosmart.com.ar/aval/` con los dos repos clonados (`avalautoparts_backend`, `avalautoparts_frontend`), rama `main` |
| PHP | 8.4 (`/opt/php8.4/bin/php`), pool php-fpm propio `avalautoparts-staging` (`/etc/php/8.4/fpm/pool.d/avalautoparts-staging.conf`, `open_basedir` al backend) |
| nginx | bloque `AVAL STAGING` dentro de `sites-available/clientes.nexosmart.com.ar` + `snippets/avalautoparts-staging-php.conf` (mismo esquema que el staging de Tecnoservicios). Respaldo previo: `clientes.nexosmart.com.ar.bak-20261218-aval` |
| MySQL | 8.4, base `avalautoparts_staging`, usuario `avalautoparts_stg` (@localhost y @127.0.0.1, solo esa base) |
| Redis | instancia del puerto 6390 (con contraseña), bases 12 (datos/colas/sesión) y 13 (cache), prefijo `avalautoparts_stg_` |
| Sesión | cookie `sid` con `path=/aval`, dominio `clientes.nexosmart.com.ar`, secure, httponly |
| Workers | Supervisord, 9 procesos `avalautoparts-staging-*` generados por `supervisor:sync` (colas default×2, mail, avisos, facturacion, importacion, archivos, proyecciones + scheduler) |
| Mail | `MAIL_MAILER=log` hasta tener la API key de Resend y el dominio verificado |
| Front | build en el servidor: `npm ci && VITE_API_BASE_URL=/aval npx vite build --base=/aval/` |

**Deploy a staging** (desde `/var/www/clientes.nexosmart.com.ar/aval/`, PHP = `/opt/php8.4/bin/php`):
1. Backend: `git pull` · `composer install --no-dev --optimize-autoloader` · `php artisan migrate --force` · `php artisan db:seed --force` · `php artisan config:cache && php artisan route:cache && php artisan event:cache` · `chown -R www-data:www-data storage bootstrap/cache` · `php artisan supervisor:sync` · `php artisan queue:restart`.
2. Front: `git pull` · `npm ci` · `VITE_API_BASE_URL=/aval npx vite build --base=/aval/`.
3. Verificar: `curl -s https://clientes.nexosmart.com.ar/aval/api/health` (200, todo `true`) y `/aval/api/errors` con el token (sin errores nuevos).

**Migraciones con triggers:** el servidor tiene el binlog activo y el usuario `avalautoparts_stg` no puede crear triggers (error 1419). Las migraciones se corren con root por socket (`config:clear` antes, porque con la config cacheada no toma las variables): `DB_HOST=localhost DB_SOCKET=$(mysql -N -e "select @@socket") DB_USERNAME=root DB_PASSWORD= php artisan migrate --force`, y después se vuelve a cachear. MySQL no revierte el DDL: si una migración falla a mitad, deja creadas sus tablas sin registrarla, y hay que borrarlas (vacías) antes de reintentar. Así fue el deploy del 30-dic-2026 (respaldo previo en `/var/backups/nx-20261230-aval`).

El seeder principal (`DatabaseSeeder`) corre con `--no-dev`: no puede usar factories ni Faker. Los usuarios e2e van en un seeder aparte.

Checklist de lo que necesita cada entorno en el primer deploy:

| Qué | Para qué | Mínimo propuesto |
|---|---|---|
| **Servidor** (VPS / servidor de NexoSmart) | API + workers | Ubuntu LTS, 2 vCPU, 4 GB RAM (staging); producción a dimensionar con el volumen (§2 de arquitectura: 41 usuarios, ~175.000 piezas) |
| **Dominio** | API y front | Subdominios para API y SPA bajo un mismo dominio (cookie de sesión compartida), p. ej. `api.<dominio>` / `app.<dominio>` en producción y sus equivalentes de staging |
| **MySQL 8** | Base | Instancia o base separada por entorno; usuario de la app sin privilegios de administración |
| **Redis** | Cache, colas, sesión, rate limiter | Con contraseña, solo red privada; un índice / prefijo por entorno si se comparte |
| **Supervisord** | Workers y scheduler | Instalado, con `conf.d` escribible por el usuario de deploy |
| **Certificado TLS** | HTTPS forzado | Let's Encrypt con renovación automática |
| **Resend** | Mail | Dominio verificado (SPF, DKIM, DMARC) para el `noreply@`; casilla real de reply-to que defina Aval |
| **Backups** | §8 | Destino fuera del servidor, cifrado |
| **Acceso** | Deploy | Usuario de deploy con clave SSH; quién del equipo tiene acceso |

## 7. Monitoreo

- `/health` y `/errors` (protegido por `ERRORS_TOKEN`), canal de log `errors`: los instala `/bug-report setup`.
- Logs: `storage/logs` con rotación diaria (`LOG_STACK=daily`), nivel `warning` en producción. Sin datos personales ni secretos en los logs.
- `supervisorctl status` para workers; `php artisan queue:failed` para jobs fallidos.

## 8. Backups

- **Base de datos:** `mysqldump --single-transaction --routines --triggers` diario (programado como tarea del scheduler de Laravel o de Supervisord, nunca crontab), **cifrado**, copiado **fuera del servidor**. Retención propuesta: 7 diarios, 4 semanales, 12 mensuales (a confirmar con Juani).
- **Archivos privados** (`storage/app/private`: fotos, documentos del trámite, comprobantes): copia incremental diaria al mismo destino, cifrada.
- **Antes de cada deploy con migraciones:** backup puntual de la base.
- **Prueba de restauración** mensual en una base aparte (nunca sobre la de producción ni dropeando bases existentes); se anota el resultado en `docs/bitacora.md`.
- Acceso a los backups: solo DevOps y Juani. Los datos son de Aval: exportables a su pedido.
