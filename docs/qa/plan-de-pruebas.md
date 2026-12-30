# Plan de pruebas — Aval Autopartes, Etapa 1

- **Estado:** propuesto (Sprint 0, 18-dic-2026). Lo aprueba Juani junto con la arquitectura.
- **Rol que lo firma:** QA (aseguramiento). El protocolo de roles en paralelo (§4) es responsabilidad de QA; la puerta de staging la firma DevOps.
- **Marco:** prompt de desarrollo `C:\NexoSmart\Projects\avalautoparts\docs\handoff\2026-12-18-prompt-desarrollo-etapa-1.md` (§2, §3, §5, §6, §7), método de dirección `C:\NexoSmart\Projects\avalautoparts\docs\plan-de-testing.md`, contrato `C:\NexoSmart\Projects\avalautoparts\docs\sdr\sdr-final.md` v2.1 (§5, §11, §12).
- **Documentos hermanos:** `docs/qa/matriz-trazabilidad.md` (sección → regla → historia → test), `docs/qa/matriz-roles-modulos.md` (módulo × rol, la escribe el PO/Analista), `docs/historias/*.md` (ids `H-<ROL>-NN`), `docs/seguridad.md`.

> La regla que ordena todo el plan: **la fuente de verdad de cada test es el párrafo del documento**, no lo que recordemos. Un test que no puede citar su sección no está terminado.

---

## 1. Reglas que no se negocian

1. 🔴 **La base de tests es `avalautoparts_testing`**, otra base MySQL real. Nunca la de desarrollo (`RefreshDatabase` la borra). `phpunit.xml` fija `DB_DATABASE=avalautoparts_testing` y `APP_ENV=testing`, y el `TestCase` base **aborta** si el nombre de la base conectada no es `avalautoparts_testing` (o `avalautoparts_testing_test_N`, las que crea `--parallel`).
2. 🔴 **Nunca se dropea una base para "limpiar"**. Se crea con `CREATE DATABASE IF NOT EXISTS`; se limpia con migraciones y truncado **dentro de la base propia**. No se usa `--recreate-databases`.
3. 🔴 **Nunca dos agentes corriendo tests contra la misma base a la vez.** El script `composer test` toma un candado (`storage/framework/testing.lock`, con PID y hora); si está tomado, no corre y lo dice. Los runners del §4 toman `GET_LOCK('e2e_<rol>')` en MySQL antes de tocar su base.
4. 🔴 **Una suite verde con 0 assertions no prueba nada.** PHPUnit con `failOnRisky`, `failOnEmptyTestSuite`, `beStrictAboutTestsThatDoNotTestAnything`; Vitest con `passWithNoTests: false` y `expect.hasAssertions()` en el setup; Playwright con `forbidOnly` y un chequeo que falla la historia si no ejecutó ningún `expect`. **Muchas fallas con 0 assertions = la base no levantó** (MySQL de Laragon no arranca por CLI): se reporta como infraestructura caída, nunca como resultado.
5. 🔴 **Fixtures que no reflejan el material real no prueban nada.** Los juegos de datos (§5) son ficticios **en los valores** pero copian **la forma** del material real: 41 piezas en una planilla de varias hojas, 32 líneas por remito, grafías desparejas, piezas sin precio. Los lectores de archivos (planilla del ente, libros, listado de ventas de la convivencia) se prueban además contra **copias locales del material real, fuera del repo** (§2.6).
6. 🔴 **Datos ficticios y que se vean ficticios** (§5.1). Nunca CUIT, DNI, dominios, motores, chasis ni obleas reales en el repo, en logs, en capturas ni en reportes.
7. **Nada se marca terminado sin evidencia**: salida de la suite, curl con código y payload, captura o trace.
8. 🔴 **Cada vez que se termina un módulo se prueba con los 12 usuarios, uno por uno, en todo lo que el módulo hace.** No alcanza con los roles que lo usan. El detalle está en §4.11.

---

## 2. La pirámide

| Capa | Herramienta | Qué prueba | Dónde corre | Cuándo |
|---|---|---|---|---|
| Unit de dominio | PHPUnit/Pest (lo elige el CTO en un ADR; el plan no depende de eso) | Value objects, máquinas de estado, estrategias, reglas puras | Sin base | Cada commit |
| Feature / E2E de API | `php artisan test` | Cada caso de uso por HTTP: permitido, denegado, IDOR, validación, idempotencia | `avalautoparts_testing` | Cada PR (CI) |
| Arquitectura | deptrac o `arch()` de Pest | Capas, límites de módulo, prohibiciones (§2.3) | Sin base | Cada PR (CI) |
| Front: componentes | Vitest + Testing Library + MSW | Guards por permiso, los cuatro estados de cada pantalla, formularios | jsdom | Cada PR (CI) |
| Front: flujos | Playwright | Camino feliz por feature, celular incluido | Backend e2e propio | Cada PR del front |
| Los 12 usuarios por módulo | `npm run puerta -- --modulo=<modulo>` en el repo del front (§4.11) | Cada acción del módulo con cada usuario: lo permitido se hace, lo prohibido no se ve y el backend lo rechaza | Hasta 4 runners | Cada vez que se termina un módulo |
| Historias por rol | Playwright + runner por rol (§4) | Cada historia del pack, con el usuario de su rol | Una instancia por rol | Puerta de staging y cierre de entrega |
| Material real local | PHPUnit, grupo `material-real` | Lectores de PDF/Excel contra copias reales | Local, fuera de CI | Antes de subir Importación y Trámites |
| QC | Humano + agente, sin mirar código | El producto contra el documento, regla por regla | Staging | Cierre de cada entrega |

### 2.1 Unit de dominio

Nombres que dicen la regla (`test_rp_no_se_reutiliza_aunque_el_caso_se_anule`). Lo mínimo por módulo de la Entrega 1:

- **Value objects:** `Rp` (correlativo, positivo, inmutable), `NumeroOblea` (los tres formatos: histórica 8 dígitos, etiqueta 04D 10 dígitos, nueva 2 letras + 8; extensible sin tocar los existentes; normalización de grafías, ver abajo), `Ubicacion` (predio + zona letra + sector número), `Importe`, `RangoAnios`, `Cuit` (dígito verificador, ver abajo).
- **`NumeroOblea`, grafías que son la misma oblea** (resuelto: el ente consulta la oblea "sin los ceros a la izquierda", D-186): se igualan mayúsculas y minúsculas, espacios, guiones, puntos, "RUDAC" / "N°", paréntesis **y los ceros a la izquierda entre los formatos numéricos** (la histórica de 8 dígitos, la etiqueta del 04D de 10 y la forma sin ceros de la factura). El formato `AA`+8 **no** se compara con los numéricos. Se guarda la grafía leída tal cual; la igualdad y la unicidad se evalúan sobre la forma sin ceros. Tests: `test_oblea_de_8_de_10_y_sin_ceros_es_la_misma`, `test_oblea_con_letras_no_se_iguala_a_una_numerica`, `test_oblea_guarda_la_grafia_leida`, `test_dos_filas_iguales_sin_ceros_se_bloquean_y_van_a_revision` (nunca se fusionan solas). Del QR de las obleas nuevas se extrae el `AA`+8 del contenido escaneado; si no está, el test espera que se pida tipearlo.
- **`Cuit`:** el validador del borde **no se relaja** por los datos de prueba. Los ficticios salen de un generador con el dígito **calculado** (§5.1); `20-00000000-0` es el caso negativo (`test_cuit_con_digito_verificador_invalido_es_rechazado`), y un NN cuyo cálculo da 10 se saltea (no existe con prefijo 20).
- **Máquinas de estado (State):** caso (incluye `Anulado` y `PorIdentificar`), trámite / semáforo (`Rojo → Blanco → Azul`; no pasa a `Blanco` sin documentación física en Bahía Blanca), pieza (`Sugerida / Confirmada / Descartada`; figura en certificado → oblea pegada → habilitada), orden de desarme (Entrega 2). Para cada máquina: **todas las transiciones válidas pasan y todas las inválidas fallan** (tabla completa, no ejemplos sueltos).
- **Estrategias:** circuito de baja `Fisica04D` / `DigitalIpv`; prioridad de la orden (Entrega 2); reparto del costo de la batea en partes iguales (redondeo: el centavo que sobra se asigna de forma determinística y la suma da exacto el total).
- **Reglas puras:** alarma de los 365 días desde `fecha_fin_tramite`, con primer aviso y entrada a "por vencer" a los **90 días** del vencimiento y segundo aviso a los **30** (configurables); cotización del dólar del **Banco Nación**, medio entre compra y venta del día del pago, sin cotización publicada → último día hábil anterior marcado, sin respuesta → "cotización pendiente" con carga manual marcada (nunca un valor inventado: la fuente se reemplaza por un doble en los tests, sin red); cruce del importador diario de ventas (oblea sin ceros → si no, RP + pieza del catálogo → si no cruza o cruza con más de una, a la lista manual); reiterativo a los N días hábiles configurables (5 de partida); nivel de reposición de obleas (promedio de vehículos IPV + 04D de los últimos 3 meses × promedio de piezas por vehículo); recorte 3×2 de fotos (vertical → fondo blanco a los costados; más apaisada que 3×2 → arriba y abajo).
- **Configuración, no constantes:** un test por parámetro (365, 90 y 30 días de aviso, 5 días hábiles, topes de zona y sector, 15 días de reserva, 30/15 de garantía, $100.000 de seña) que lo cambia en configuración y verifica que la regla lo toma.

### 2.2 Feature / E2E de API — permitido y denegado por endpoint

Por cada caso de uso, como mínimo:

1. **Permitido**: usuario con el permiso → código y payload esperados `{ data, message, errors }`, y el estado en la base.
2. **Denegado por permiso**: usuario autenticado sin el permiso → `403`, y **la base no cambió**.
3. **No autenticado** → `401`.
4. **IDOR / fuera de alcance**: usuario con el permiso pero el recurso fuera de su alcance (otra sucursal, área Compras para quien no es de Compras, registro de otro usuario cuando el alcance es "lo propio") → `404` (no se confirma que existe), y la base no cambió. Ver `docs/seguridad.md` §3.
5. **Validación en el borde**: el FormRequest rechaza con `422` y el mensaje útil.
6. **Idempotencia** donde hay efecto que no se puede duplicar: mismo `Idempotency-Key` dos veces → un solo efecto (RP, oblea asignada, aviso, pago, comprobante).

**Los permisos se cargan desde la matriz, nunca desde nombres de rol en el test.** Dos helpers: `actingAsWithPermissions([...])` (permisos sueltos) y `actingAsRolInicial('Vendedor')` (la matriz de arranque sembrada). Tests transversales obligatorios:

- **Cobertura de autorización:** recorre `Route::getRoutes()` y falla si una ruta fuera de la lista blanca pública (`/`, `/health`, `/errors` con token, login, la lista de sucursales de la pantalla de entrar, recuperación de contraseña, CSRF de Sanctum). La lista de sucursales es pública porque se elige al entrar, antes de tener sesión (`sdr-final.md:621`, C.0: usuario, contraseña y sucursal), y devuelve solo identificador y nombre de las sucursales activas no tiene autenticación **y** un permiso declarado. Una ruta nueva sin permiso rompe la CI.
- **Matriz editable en caliente:** se destilda un permiso desde el panel (API) y la siguiente request del usuario ya da `403` — sin reloguear y sin esperar a que venza el cache.
- **Los permisos se suman:** usuario con dos roles puede lo de los dos; un ajuste puntual "quitar" a la persona **le gana a su rol** porque se aplica último (§5.2, "sumar o quitar un acceso concreto a una persona sin tener que crear un rol nuevo"): `test_ajuste_personal_quitar_gana_sobre_el_rol`. Con varios roles, la **franja horaria es la unión** de las de sus roles (`test_franja_con_varios_roles_es_la_union`).
- **Solo lectura:** el perfil de solo lectura recibe `200` en todo `GET` y `403` en todo `POST/PUT/PATCH/DELETE`, **salvo lo propio de la persona**: sesión, contraseña, sucursal, sus avisos y su correo (`docs/seguridad.md` §2; `sdr-final.md:621`, `:633` y `:637`, "Quién la usa: todos"). Test generado sobre todas las rutas, con esa lista de excepciones escrita una por una.
- **Ver precios es un permiso:** sin él, ningún payload trae precio (se verifica la **ausencia de la clave** en la respuesta, no que la UI no lo pinte).
- **Permiso protegido "Caso Complicado":** dos casilleros protegidos (poner y levantar) con el mismo titular de arranque; solo quien tiene cada uno lo hace; el caso marcado no admite orden de desarme ni compactación.
- **Invariante 7 (avisa, no bloquea, §6.7):** emitir un comprobante que cubre menos de lo cobrado con medios que documentan (acumulado por venta) **sin** `confirmar_cobertura` → `422` con la diferencia y nada emitido; **con** la confirmación → se emite y queda quién confirmó, cuándo y por cuánto. No pide autorización de un superior. `test_factura_por_menos_de_lo_documentado_avisa_y_exige_confirmacion`, `test_sin_confirmacion_no_se_emite`.

### 2.3 Tests de arquitectura

- Domain no importa `Illuminate\*` ni Infrastructure; las dependencias van solo hacia adentro (Http → Application → Domain ← Infrastructure).
- Un módulo no usa modelos ni tablas de otro: solo su interfaz pública o eventos.
- Controllers sin Eloquent directo; toda escritura pasa por una Action.
- `declare(strict_types=1)` en todo `app/`; sin `dd`, `dump`, `var_dump`, `env()` fuera de `config/`.
- **Sin roles escritos en el código:** falla si aparece `'Vendedor'`, `'Administrador'`, `hasRole(` o similares fuera de seeders y de la matriz inicial.
- **Sin números mágicos de negocio** en Domain/Application (365, 100000, los días de reserva y garantía): se buscan y deben venir de configuración.
- El adapter falso de ARCA no se puede registrar con `APP_ENV=production` (el provider lanza excepción) y el switch de entorno e2e no existe fuera de `e2e.*`.
- Ningún `catch (\Throwable|\Exception)` que no relance o registre el mensaje original.

### 2.4 Frontend

- **Vitest + Testing Library + MSW**, mínimo un test funcional por feature. Obligatorio en cada pantalla: los estados **carga, vacío, error y sin permiso**; el guard por permiso oculta botones y rutas (pero la seguridad la prueba el backend: §2.2); el formulario muestra los `422` del backend en su campo; el guardado automático de las cargas largas retoma desde lo último guardado (§4 del documento).
- 🔴 **El front no duplica reglas de negocio**: los tests del front verifican forma y que se muestre lo que dice el backend, no recalculan la regla.
- **TypeScript strict, sin `any`**: `tsc --noEmit` y el build de producción (`vite build`) en CI — el primero solo no alcanza.
- **Playwright de flujos:** un camino feliz por feature, contra un backend e2e real (no mocks). Proyectos de escritorio y de **celular** (viewport y touch de un teléfono) para recepción, ocupación, depósito y faltantes. **Señal despareja:** `context.setOffline(true)` en medio de una carga → la pantalla la muestra "no enviada" → al volver la señal se envía **una sola vez** (se verifica por API que no se duplicó). **Computadora compartida (ADR-006):** el borrador y la cola de envío llevan el usuario en la clave; cerrar sesión con envíos pendientes **avisa**, y si entra otra persona en el mismo navegador **no ve** los borradores del anterior ni se envían con su sesión.

### 2.5 Rendimiento — la consulta del mostrador

Criterio 1 de §12 (*"en segundos"*) y §2 del prompt (*~3.500 vehículos y su stock*). Seeder de volumen `E2eVolumenSeeder`: 3.500 vehículos ficticios, ~41 piezas por vehículo (la planilla real trae 41), repartidas entre estantería y "puestas en el vehículo". Se mide el tiempo de respuesta de la consulta por pieza, RP, oblea, marca/modelo/año y ubicación con `EXPLAIN` sin full scans y un umbral de **p95 ≤ 2 s del lado del servidor** con ~3.500 vehículos y ~143.000 piezas. Es una **vara interna de QA, no un compromiso con el cliente**: el criterio de aceptación sigue siendo el texto de §12. Corre antes de subir `Stock` y al cierre de la Entrega 1.

### 2.6 Material real, solo local

Grupo `material-real`, excluido de CI. Lee de `AVAL_MATERIAL_REAL_DIR` (copias locales de `C:\NexoSmart\Projects\avalautoparts\docs\referencias\...`, nunca dentro del repo de código). Verifica **cantidades y forma**, no contenido: la planilla de individualización da 41 piezas con códigos contiguos; un PDF de varias hojas se lee completo; el libro de remitos se agrupa en ~4.937 remitos y no en 80.529 filas. **El reporte imprime solo cuentas**, nunca un dominio, un número de oblea ni una razón social. Se corre antes de subir `Tramites` (importación de la planilla) e `Importacion`.

---

## 3. Entornos de prueba

| Entorno | Base | Redis | Para qué |
|---|---|---|---|
| Desarrollo | `avalautoparts` | prefijo `aval_dev_` | Trabajo diario. **Ningún test la toca.** |
| Tests | `avalautoparts_testing` (+ `_test_N` de `--parallel`) | DB 15, prefijo `aval_testing_` | Suite de PHPUnit |
| E2E por rol | `avalautoparts_e2e_<rol>` (una por rol) | DB `n` del rol, prefijo `aval_e2e_<rol>_` | Playwright y la puerta de staging (§4) |
| Staging | la de staging | la de staging | Lo que ya pasó la puerta; QC y el cliente |

---

## 4. 🔴 La puerta de staging: los roles en paralelo, resuelta

### 4.0 Base implementada: `npm run e2e:real`

> **Implementado en el front** (`npm run e2e:real`; detalle en `avalautoparts_frontend/docs/e2e-real.md`). Un runner es un sufijo (`E2E_SUFFIX=ven`).
>
> **La base.** El runner crea `avalautoparts_e2e_<sufijo>` con `CREATE DATABASE IF NOT EXISTS` y nunca hace DROP. Antes de migrar verifica cuatro cosas: que Laravel resuelva esa base, que `APP_ENV` no sea production, que la config no esté cacheada y que `storage_path()` sea el del runner. Recién ahí corre `migrate:fresh --seed --seeder=E2eBaseSeeder`.
>
> **El aislamiento.** Va por variables del proceso PHP, sin tocar `.env`, porque Laravel carga `.env` inmutable: `DB_DATABASE`, `SESSION_COOKIE`, `SANCTUM_STATEFUL_DOMAINS`, `CACHE_STORE/LIMITER=database`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log`, `LARAVEL_STORAGE_PATH` y `E2E_PASSWORD` (al azar en cada corrida si no viene).
>
> **Cómo se sirve.** El backend se levanta con `php -d variables_order=EGPCS -S`, no con `artisan serve`. El front se sirve con `vite preview` en `<sufijo>.e2e.localhost`, con un build propio con `--base` (por defecto `/aval/`), y hace proxy de `/api` y `/sanctum` al backend del runner.
>
> **En paralelo.** Varios roles a la vez son varios `npm run e2e:real` con sufijos distintos. Los puertos de §4.2 se pueden fijar con `E2E_BACKEND_PORT` y `E2E_FRONT_PORT`.
>
> **Verificado en Laravel 13 y PHP 8.3 en Windows**, con tres correcciones a lo que dice este plan:
> - `LARAVEL_STORAGE_PATH` solo se lee de `$_ENV` o `$_SERVER`, y tiene que ser una ruta absoluta. Por eso no sirve `artisan serve`: sin `--no-reload`, saca las variables que no están en su lista de paso.
> - `PHP_CLI_SERVER_WORKERS` no funciona en Windows. Dentro de cada runner los tests van en serie; el paralelo es entre runners.
> - El plan B de worktrees no hizo falta. El `e2e:reset` de §4.3 (migrar y vaciar las tablas) sigue pendiente; hoy el runner usa `migrate:fresh`.

### 4.1 Decisión: una instancia del backend por runner (no la base elegida por cabecera)

**Se levanta una instancia completa del backend por rol**: su proceso web, su worker de colas, su `.env.e2e.<rol>` generado, su base, su Redis, su carpeta `storage/` y su host. **Se descarta** la opción de una sola instancia que elige la base por una cabecera HTTP, por dos motivos:

1. **Seguridad.** Un código que elige la base según lo que manda el cliente es, si alguna vez llega a staging o a producción por un error de configuración, una puerta para leer o escribir cualquier base. La regla es que **ese switch no puede existir fuera de e2e**; la forma más segura de cumplirla es **que no exista en ningún entorno**.
2. **Aislamiento real.** La cabecera solo cambia la base de esa request. Los **jobs de la cola**, los **eventos** (`VehiculoRecibido` carga piezas, los avisos al tramitador), el **scheduler** (alarma de 365 días, reiterativo) y los archivos **no ven la cabecera**: escribirían en la base equivocada y darían el verde falso que el §7 quiere evitar. Con una instancia por rol, todo lo que dispara un runner queda dentro de su rol.

El costo es memoria (§4.8) y está acotado por el tope de paralelo.

### 4.2 Qué tiene cada runner

Slug del rol = el prefijo de sus historias en minúscula (los del pack por rol). Si `docs/historias/` usa otros prefijos, esta tabla se alinea a ellos.

| n | Rol | Slug | Usuario | Base | Backend | Front (host) | Redis DB |
|---|---|---|---|---|---|---|---|
| 1 | Administración | `adm` | `administracion@e2e.test` | `avalautoparts_e2e_adm` | `127.0.0.1:8101` | `http://adm.e2e.localhost:5201` | 1 |
| 2 | Predio (receptor y desarmador) | `pre` | `predio@e2e.test` | `avalautoparts_e2e_pre` | `:8102` | `pre.e2e.localhost:5202` | 2 |
| 3 | Buscador | `bus` | `buscador@e2e.test` | `avalautoparts_e2e_bus` | `:8103` | `bus.e2e.localhost:5203` | 3 |
| 4 | Vendedor | `ven` | `vendedor@e2e.test` | `avalautoparts_e2e_ven` | `:8104` | `ven.e2e.localhost:5204` | 4 |
| 5 | Depósito y logística | `log` | `deposito@e2e.test` | `avalautoparts_e2e_log` | `:8105` | `log.e2e.localhost:5205` | 5 |
| 6 | Facturación | `fac` | `facturacion@e2e.test` | `avalautoparts_e2e_fac` | `:8106` | `fac.e2e.localhost:5206` | 6 |
| 7 | Supervisión y dirección | `sup` | `supervision@e2e.test` | `avalautoparts_e2e_sup` | `:8107` | `sup.e2e.localhost:5207` | 7 |
| 8 | Administrador del sistema | `sis` | `sistema@e2e.test` | `avalautoparts_e2e_sis` | `:8108` | `sis.e2e.localhost:5208` | 8 |

**El `.env.e2e.<rol>`** lo genera `scripts/e2e/up` desde `.env.e2e.example` (versionado, sin secretos) y queda gitignored:

```dotenv
APP_ENV=e2e.ven                  # Laravel carga .env.e2e.ven cuando APP_ENV viene del entorno
APP_DEBUG=false                  # se prueba como se va a usar: sin trazas en la respuesta
APP_URL=http://ven.e2e.localhost:5204
DB_DATABASE=avalautoparts_e2e_ven
REDIS_DB=4
REDIS_CACHE_DB=4
REDIS_PREFIX=aval_e2e_ven_
CACHE_PREFIX=aval_e2e_ven_cache_
QUEUE_CONNECTION=redis
SESSION_DRIVER=database
SESSION_COOKIE=aval_e2e_ven_session
SESSION_DOMAIN=ven.e2e.localhost
SANCTUM_STATEFUL_DOMAINS=ven.e2e.localhost:5204
LARAVEL_STORAGE_PATH=storage/e2e/ven   # logs, archivos privados, cache de vistas: propios del runner
MAIL_MAILER=log                  # el correo queda en el log del runner; el aviso se verifica por API
FACTURACION_DRIVER=fake                 # ver 4.7
E2E_PASSWORD=<generada por corrida>
```

📌 `LARAVEL_STORAGE_PATH` y la carga de `.env.<APP_ENV>` se verifican contra la versión exacta de Laravel (laravel-boost o context7) **por quien arma `scripts/e2e/up` (DevOps, con QA), al crearlo y antes de la primera corrida de la puerta**; si la versión no los soporta, el plan B es **un worktree por rol** con `vendor` copiado. **Nunca `config:cache`** en e2e: congela un `.env` y mezcla runners.

**Host propio por rol (`<rol>.e2e.localhost`)**: Chromium resuelve `*.localhost` a la máquina local, y como las cookies no se separan por puerto, el host distinto es lo que **garantiza que la cookie de sesión de un rol nunca viaje a otro**. El front se sirve con `vite preview` del build e2e, con proxy de `/api` y `/sanctum` al backend del rol: misma origen, sin CORS.

**Perfil de navegador por runner:** Playwright con un **contexto nuevo por historia** y `storageState` del rol en `e2e/.auth/<rol>.json` (gitignored), generado por el login del usuario del rol al empezar la historia. Nunca se usa el Chrome personal ni un perfil compartido (Claude in Chrome no sirve para el paralelo: maneja el navegador real de la persona).

### 4.3 Base y datos: creados y sembrados por el propio runner

`php artisan e2e:reset --rol=ven` (comando que solo existe si `APP_ENV` empieza con `e2e.`):

1. Verifica que `DB_DATABASE` cumpla `^avalautoparts_e2e_[a-z]{3}$` y coincida con el rol pedido. Si no, aborta.
2. Toma `GET_LOCK('e2e_ven')`; si otro proceso lo tiene, aborta (dos corridas sobre el mismo rol).
3. `CREATE DATABASE IF NOT EXISTS avalautoparts_e2e_ven` (nunca `DROP DATABASE`, nunca sobre una base ajena).
4. `migrate --force` (no `migrate:fresh`).
5. Trunca las tablas **de su base** (menos `migrations`), vacía su prefijo de Redis y su `storage/e2e/<rol>/app`.
6. Siembra `E2eBaseSeeder` + `E2e<Rol>Seeder` (§5).
7. Libera el candado e imprime un resumen con cuentas (no datos).

Se corre **antes de cada historia**: cada historia arranca del mismo estado conocido.

### 4.4 Ciclo de una corrida

1. **Candidato.** El commit del módulo, con su CI en verde. DevOps lo levanta en la máquina de QA o en el host de staging (lo fija `docs/deploy.md`); el protocolo es el mismo.
2. **Qué usuarios.** Los 12, siempre, sobre todas las acciones del módulo (§4.11). Va primero: si falla, no se sigue con las historias.
3. **Qué historias.** Todas las `H-<ROL>-NN` que tocan el módulo, sean del rol que sean (`docs/qa/matriz-roles-modulos.md`), según la columna "módulos que toca" de cada historia, y las que ya pasaron en puertas anteriores y dependen de él (regresión).
4. **Levantar.** `scripts/e2e/up -Roles adm,pre,ven,log` (hasta 4 a la vez) → por rol: genera el `.env`, crea la base, levanta `php artisan serve` (con `PHP_CLI_SERVER_WORKERS=4`), `queue:work` y `vite preview`. Verifica `/health` de cada uno.
5. **Oleadas.** En cada oleada, **una historia por rol, hasta 4 roles a la vez**. La sesión principal (QA) lanza **en un solo mensaje** un subagente `general-purpose` por rol, cada uno con el prompt único (§4.5) y los datos de **su** historia. Cuando terminan todos, la siguiente oleada. Un rol con más historias tiene más oleadas; los otros quedan libres. *Así se cumple literal "una sesión por historia, con el mismo prompt": cada subagente arranca sin contexto previo, con su base recién sembrada y su navegador nuevo; y dos historias del mismo rol nunca corren a la vez porque comparten instancia.*
6. **Juntar.** Cada subagente devuelve un bloque JSON (§4.5). QA los junta en `docs/qa/corridas/<fecha>-<modulo>.md` (§4.9).
7. **Bajar.** `scripts/e2e/down` detiene los procesos. **Las bases quedan** (no se borran): la próxima corrida las trunca y resiembra.

**Workflow:** el fan-out con la herramienta Workflow **solo si Juani lo autoriza**. Mientras tanto, subagentes `general-purpose`, en tandas de hasta 4 por oleada.

### 4.5 El prompt único

Todas las sesiones corren **este texto**, cambiando solo lo que va entre `{llaves}`. Lo completa la sesión principal con los datos de la historia y del rol (§4.2).

````text
Sos un runner de QA de Aval Autopartes. Probás UNA historia de usuario, manejando la aplicación de verdad con un navegador, con el usuario de UN rol. No corregís código, no cambiás datos por fuera de la pantalla y no tocás nada de otro rol.

HISTORIA
- Id: {HISTORIA_ID}
- Rol: {ROL_NOMBRE} (slug {ROL})
- "Como {ROL_NOMBRE} quiero {ACCION} para {OBJETIVO}"
- Pantalla (Anexo C): {PANTALLA}   ·   Botón: {BOTON}   ·   Dispositivo: {computadora|celular}
- Sección del documento: {SECCION}
- CRITERIO DE ACEPTACIÓN (párrafo textual del documento v2.1; es lo único que decide si pasa):
  """{PARRAFO_TEXTUAL}"""
- Lo que NO debe poder hacer este rol en esta pantalla (de la matriz de permisos): {DENEGADOS}
- Datos sembrados que usa: {DATOS}   (todos ficticios: dominios ZZ…ZZ, obleas AB000000NN, CUIT 20-000000NN-D)

TU ENTORNO (solo este; cualquier otro está prohibido)
- Front: {FRONT_URL}   ·   API: {API_URL}
- Usuario: {USUARIO}   ·   Contraseña: variable de entorno E2E_PASSWORD del archivo {ENV_FILE}
- Verificación de estado: solo GET a la API con el usuario solo-lectura@e2e.test.
- Evidencia: {EVIDENCIA_DIR}

PASOS
1. Previo: GET {API_URL}/health debe dar 200 y el nombre de base informado por `php artisan e2e:whoami` (con APP_ENV=e2e.{ROL}) debe ser avalautoparts_e2e_{ROL}. Si no, resultado BLOQUEADO (infraestructura).
2. Resetear: `APP_ENV=e2e.{ROL} php artisan e2e:reset --rol={ROL}`. Nunca otra base, nunca DROP.
3. Si no existe, escribí e2e/historias/{HISTORIA_ID}.spec.ts (Playwright, project "{ROL}"): login con {USUARIO} por la pantalla de entrar (nunca un administrador, nunca por API), y los pasos de la historia por la interfaz, como lo haría la persona. Si existe, releelo contra el CRITERIO y corregilo si no lo cubre.
   - Un expect por cada afirmación del CRITERIO que se vea en pantalla.
   - Un expect por cada cosa de {DENEGADOS}: el botón o la ruta no está, y el intento directo a la API da 403 o 404.
   - Captura después de cada paso. Falla ante cualquier console.error, pageerror o respuesta 5xx.
4. Corré: `npx playwright test e2e/historias/{HISTORIA_ID}.spec.ts --project={ROL}`.
5. Verificá el estado por API (GET con solo-lectura): lo que el CRITERIO dice que queda registrado existe, con los valores esperados, y no hay duplicados.
6. Mirá las capturas: lo que dice el CRITERIO se ve, con las palabras del cliente (RP, oblea, semáforo, seña...). Ningún código interno (P-XX, D-XXX, RN-XX), ni "en negro", ni "Ruta 3" en pantalla.

VEREDICTO
- PASÓ: se cumple cada afirmación del CRITERIO, los DENEGADOS están denegados, la consola quedó sin errores, no hubo 5xx y el estado por API coincide. Todo con evidencia.
- FALLÓ: cualquier afirmación del CRITERIO no se cumple, un DENEGADO se pudo hacer, hubo error de consola o 5xx, o el estado por API no coincide. Indicá el paso, lo esperado (citando el CRITERIO) y lo obtenido.
- BLOQUEADO: el entorno no levantó, faltan datos sembrados, o el CRITERIO es ambiguo para decidir. No es verde ni rojo: decí qué falta y proponé la lectura más cercana a cómo trabaja hoy el cliente.
- Un test con 0 expects, o que pasó sin ejecutar los pasos, es FALLÓ.

NO HAGAS
- No entres con otro usuario. No escribas en la base ni en Redis. No edites seeders, código de la app ni la matriz de permisos para que pase.
- No pongas datos reales en nada. No copies contraseñas en el reporte.

DEVOLVÉ (y nada más) este bloque:
```json
{"historia":"{HISTORIA_ID}","rol":"{ROL}","resultado":"PASO|FALLO|BLOQUEADO",
 "criterio_cumplido":[{"afirmacion":"...","ok":true,"evidencia":"ruta/captura.png"}],
 "denegados":[{"accion":"...","ok":true,"evidencia":"..."}],
 "consola_errores":0,"respuestas_5xx":0,
 "estado_api":[{"get":"/api/...","esperado":"...","obtenido":"...","ok":true}],
 "trace":"{EVIDENCIA_DIR}/trace.zip","spec":"e2e/historias/{HISTORIA_ID}.spec.ts",
 "detalle_falla":"(solo si FALLO o BLOQUEADO)","duracion_seg":0}
```
````

**Qué recibe, en una línea:** id de historia, rol y usuario de ese rol, URL de su instancia, el párrafo textual del documento como criterio y lo que ese rol no puede hacer. **Pasó** = criterio cumplido + denegados denegados + consola limpia + estado verificado por API, todo con captura o trace.

📌 Los specs que escriben los runners quedan en el repo del front (`e2e/historias/`) y pasan por revisión de QA en PR: son la regresión de la próxima puerta. QA revisa especialmente que los `expect` afirmen el criterio y no algo más débil.

### 4.6 Cada runner entra con su rol, nunca con admin

- El usuario de cada runner tiene **solo** los permisos de la matriz de arranque para su rol (la propuesta del pack por rol).
- El rol **Administrador del sistema** (`sis`) prueba sus propias historias (usuarios, panel de permisos, registro de actividad). Su usuario **nunca** se usa para probar historias de otro rol ni para preparar datos: los datos los pone el seeder.
- Usuarios extra sembrados en todas las bases: `solo-lectura@e2e.test` (perfil de solo lectura, el verificador por API), `multirol@e2e.test` (Buscador + Predio: los permisos se suman), `fuera-de-horario@e2e.test` (perfil con franja que excluye la hora de la corrida: no entra y genera el aviso), `otra-sucursal@e2e.test` (Facturación de otra sucursal: IDOR).
- La contraseña de todos sale de `E2E_PASSWORD`, generada por corrida. No hay contraseñas fijas en el repo.

### 4.7 ARCA: nunca compartida

- **En la puerta de módulos** `FACTURACION_DRIVER=fake`: un doble del cliente de la API de Cuonti (`FakeEmisorComprobantes`, ADR-005) detrás de la misma interfaz del dominio, sin red. Responde por **punto de venta sembrado**, determinístico: PV `9001` → CAE ficticio; PV `9002` → no responde (prueba la bandeja de pendientes y el reintento); PV `9003` → rechazo con motivo. El provider **lanza una excepción si `FACTURACION_DRIVER=fake` con `APP_ENV=production`**, y un test de arquitectura lo verifica.
- **ARCA real de homologación solo en la corrida de la Entrega 3**, y **de a un runner** (el de Facturación): la sesión principal toma un candado (`storage/e2e/arca-homologacion.lock`) antes de lanzarlo y nadie más corre facturación real mientras tanto. El certificado de homologación vive fuera del repo (ver `docs/seguridad.md` §9).

### 4.8 Recursos: lo que requiere OK de Juani

Por runner, aproximado: backend con 4 workers + worker de colas ≈ 300 MB, `vite preview` ≈ 80 MB, Chromium headless ≈ 400 MB → **~0,8 GB por rol**; con 4 a la vez **~3,2 GB más MySQL y Redis**. Decisión: la puerta corre en la **máquina de QA** con **4 runners a la vez como máximo** (`E2E_MAX_PARALELO`): los 12 usuarios y las historias se reparten en tandas. Usar el host de staging, solo con el OK de Juani: no se toman recursos compartidos sin autorización.

### 4.9 Formato de `docs/qa/corridas/<fecha>-<modulo>.md`

```markdown
# Corrida de roles — <Módulo> — <AAAA-MM-DD>

- **Commit candidato:** <sha> (rama <rama>) · CI: <link o "verde, run N">
- **Dónde:** <máquina de QA | host de staging> · paralelo: <n> · oleadas: <n>
- **Los 12 usuarios:** `docs/qa/puertas/<modulo>.md` — <n> celdas, <n> bien, <n> mal, <n> sin probar, <n> sin definir
- **Historias corridas:** <n>, de los roles <adm, pre, ven, sup>
- **Resultado:** 🟢 SUBE | 🔴 NO SUBE — <n> historias, <n> pasaron, <n> fallaron, <n> bloqueadas

| Rol | Historia | Sección | Resultado | Evidencia |
|---|---|---|---|---|
| adm | H-ADM-01 | 6.1 | 🟢 | `e2e/resultados/<fecha>/adm/H-ADM-01/` |
| pre | H-PRE-03 | 6.2 | 🔴 | ver Falla 1 |

## Fallas
### Falla 1 — H-PRE-03 (Predio)
- **Criterio (textual):** "<párrafo>"
- **Paso:** <n> · **Esperado:** <...> · **Obtenido:** <...>
- **Evidencia:** captura `<ruta>`, trace `<ruta>`, consola `<extracto sin datos sensibles>`, GET `<ruta>` → `<respuesta resumida>`
- **Aviso a Juani:** <fecha y hora, por dónde>

## Bloqueadas
- <historia>: <qué faltó> → <propuesta>

## Firma
- QA: <fecha> · DevOps: <fecha, deploy y rollback listos | no corresponde: no sube>
```

### 4.10 El checklist de la puerta (del §7 del prompt)

Un módulo **no sube a staging** hasta que:

- [ ] Los tests de feature y E2E del módulo están en verde contra `avalautoparts_testing`, sin tests sin assertions.
- [ ] **Los 12 usuarios corrieron sobre todas las acciones del módulo y dieron lo esperado** (§4.11): `docs/qa/puertas/<modulo>.md` sin celdas mal, sin probar ni sin definir.
- [ ] Las historias del módulo (`matriz-roles-modulos.md`) corrieron y pasaron, cada una con el usuario de su rol y su base.
- [ ] Lint y tipos limpios (backend y front, `tsc --noEmit` y `vite build`).
- [ ] Si el módulo toca lectores de archivos: el grupo `material-real` corrió local y dio las cuentas esperadas.
- [ ] La evidencia quedó en `docs/qa/corridas/<fecha>-<modulo>.md`.
- [ ] DevOps firmó el deploy y existe el rollback.

🔴 **Si un usuario falla, el módulo no sube.** No se sube "con un usuario en rojo para no frenar". QA avisa a Juani con el detalle (historia, criterio textual, paso, evidencia) y, si no se arregla en el día, queda escrito en la corrida. Una historia **BLOQUEADA** tampoco cuenta como verde.

**Al cierre de cada entrega:** los 12 usuarios sobre **todos** los módulos de la entrega y la corrida **completa** de las historias de los 8 roles (no solo las del último módulo), el QC firmado (§6), las notas de la entrega y la demo grabable.

### 4.11 🔴 Los 12 usuarios en cada módulo

Regla pedida por Juani el 2026-12-21. **Cada vez que se termina un módulo se prueba con los 12 usuarios, uno por uno, en todo lo que el módulo hace**: los 8 roles de arranque (§4.2) más `solo-lectura`, `multirol`, `otra-sucursal` y `fuera-de-horario` (§4.6).

1. **Lo permitido se hace de verdad.** El usuario ejecuta la acción y se verifica el resultado, no solo que el botón esté o que la respuesta sea 200.
2. **Lo prohibido no se ve y no se puede.** El botón o la pantalla no aparece, y el backend rechaza el pedido (401 o 403) aunque se lo llame directo. El dato queda como estaba. Sobre algo de otra persona, área o sucursal pedido por su id, lo correcto es el 404 de `docs/seguridad.md` §3, idéntico al de un id que no existe (valor `oculto`).
3. **La lista de acciones sale de las rutas registradas**, no de la memoria de nadie. Una acción nueva sin su fila hace fallar la puerta.
4. **Lo esperado sale de la matriz y de las historias** (y, si se contradicen, del documento del sistema). Nunca de la base ni del código de permisos: si saliera de ahí, la prueba estaría de acuerdo consigo misma. Está en `docs/qa/puertas/esperado/<modulo>.json`, con la fuente de cada fila, y lo escribe alguien que no miró el código.
5. **Una contradicción se informa.** Si el sistema hace otra cosa que lo esperado, se avisa y se decide; no se cambia lo esperado para que pase.
6. **"Sin probar" nunca cuenta como verde.** Tampoco "sin definir", que es lo que los documentos no contestan: va a `docs/dudas.md` y lo resuelve quien dirige.

**Los valores de cada celda** en `esperado/<modulo>.json`:

| Valor | Qué se verifica |
|---|---|
| `si` | La hace de verdad y el resultado queda |
| `no` | 401 o 403, sin excepciones, y no la ve en pantalla. Un 422 acá es FALLA: el permiso va antes que la regla |
| `regla` | Tiene el permiso y lo frena una regla: 422 con el código exacto de `"regla"` en la fila (`docs/seguridad.md` §2.1), y nada cambió en la base. Una celda `regla` sin código en la fila hace fallar la puerta |
| `vacio` | 200 con la lista vacía, sin ningún dato ajeno, y la entrada no aparece en pantalla |
| `propio` | El pedido actúa solo sobre lo de quien lo hace. Se siembra el de otra persona con la misma clave: no se devuelve nada de él y queda idéntico en la base. Las respuestas válidas van en `"respuestas"` |
| `oculto` | Recurso de otra persona, área o sucursal pedido por su id: la respuesta es idéntica a la de un id que no existe (404, `docs/seguridad.md` §3) y el recurso queda igual en la base |
| `sin definir` | Los documentos no lo contestan: no es verde |

Si a un usuario le falta la condición para probar un caso (por ejemplo, tiene todas las sucursales), se arma el dato en la base e2e: no queda "sin probar".

Cada corrida guarda su grilla con fecha y commit, sin pisar las anteriores; el resumen de la última corrida completa (las tres partes) queda en `docs/qa/puertas/<modulo>.md`.

**Cómo se corre**, desde el repo del front: `npm run puerta -- --modulo=<modulo>`. El resultado queda en `docs/qa/puertas/<modulo>.md`. **Como máximo 4 runners a la vez** (§4.8).

---

## 5. Juegos de datos ficticios por rol

### 5.1 Cómo se ve un dato inventado

| Dato | Formato ficticio | Ejemplo |
|---|---|---|
| Dominio | `ZZ` + 3 dígitos + `ZZ` (y `ZZZ` + 3 para el formato viejo) | `ZZ001ZZ`, `ZZZ901` |
| Oblea nueva | `AB` + 8 dígitos | `AB00000001` |
| Oblea histórica | `99` + 6 dígitos | `99000001` |
| Oblea histórica con cero inicial (para las grafías con ceros) | `0` + `99` + 5 dígitos; la misma con 10 dígitos y sin ceros | `09900007` = `0009900007` = `9900007` |
| Etiqueta del 04D | `99` + 8 dígitos | `9900000001` |
| CUIT | `20-000000NN-D` **generado** con el dígito verificador calculado (nunca un literal escrito a mano); se saltean los NN cuyo cálculo da 10; `20-00000000-0` solo como caso negativo del validador | `20-00000000-1`, `20-00000002-8`, `20-00000003-6` (válidos) · `20-00000000-0` (inválido) |
| RP | correlativo desde `900001` | `900001` |
| Motor / chasis | prefijo `ZZ` | `ZZMOT0000001`, `ZZCHA0000000001` |
| Siniestro / certificado / control 04D | prefijo de prueba | `SIN-E2E-0001`, `CB-E2E-0001`, `CTRL-E2E-0001` |
| Personas y empresas | nombres de prueba, correos `@e2e.test` | "Compañía de Prueba Uno", `tramitador1@cia1.e2e.test` |
| Fotos | imágenes generadas con el texto "FOTO DE PRUEBA" | 1149×766, 1570×1047, y una vertical 766×1149 |
| Planilla del ente (PDF) | generada por un armador de fixtures con la **forma** de la real: 2 columnas, 41 piezas, códigos contiguos, varias hojas | ver `tests/Fixtures/README.md` |

El catálogo oficial de piezas (`listado-oficial-f04d.md` y `listado-oficial-ipv.md`, sin datos personales) sí se carga tal cual: es dato público del ente y lo necesitan las propuestas de piezas.

### 5.2 Base común (`E2eBaseSeeder`, en todas las bases)

Las cinco ubicaciones (Centro, Ruta, Parque Industrial, Garrafas, La Loma) con sus funciones y un depósito de terceros "Depósito de Prueba Otra Provincia"; zonas y sectores con tope (`Garrafas A1` con tope 2); estanterías con y sin capacidad; el catálogo oficial con su clasificación APC / C y el asterisco; 3 compañías de prueba con tramitadores y reglas de aviso distintas (una a 3 personas con todos los avisos, otra a 2 con algunos, una 04C "llega con costo" y otra "sin costo"); 2 transportes (propio y tercero); la matriz de permisos de arranque; los usuarios del §4.6; dos sucursales que venden con sus puntos de venta ficticios (`9001`, `9002`, `9003`).

### 5.3 Lo que siembra cada rol, con los casos borde del material real

| Caso borde (fuente) | Qué se siembra | Roles que lo usan | Lo que se espera |
|---|---|---|---|
| **Oblea con 5 grafías del mismo número** (libro de ventas: el mismo número escrito con y sin "RUDAC", entre paréntesis, entre guiones, con espacios) | La oblea `AB00000007` asignada a una pieza; en la planilla importada y en las búsquedas se usan `AB00000007`, `ab00000007`, `AB 0000 0007`, `AB-00000007`, `(RUDAC AB00000007)`; y `AB00000070` como número parecido pero distinto | adm, log, ven | Las cinco grafías encuentran **la misma** oblea; ninguna crea una segunda; `AB00000070` no la encuentra. Asignar `AB00000007` a otra pieza es rechazado (D-304). |
| **La misma oblea con y sin ceros a la izquierda** (D-186: el ente la consulta sin ceros; histórica de 8 con cero inicial, etiqueta del 04D de 10, factura sin ceros) | La histórica `09900007` asignada a una pieza; en la migración llega como `0009900007` y en el listado de ventas como `9900007`; `9900070` como número parecido; un `AB` de prueba con los mismos dígitos | adm, log, ven | Las tres grafías numéricas encuentran **la misma** oblea y se guarda cada grafía tal como se leyó; cargar `0009900007` en otra pieza **se bloquea y va a revisión** (no se fusiona); `9900070` y el `AB` no la encuentran. |
| **Factura de proveedor que cubre varios vehículos** (§6.1: "vehículos varios") | `FacturaProveedor` FP-E2E-0001 imputada a 3 casos (`ZZ011ZZ`, `ZZ012ZZ`, `ZZ013ZZ`) y una orden de pago que cubre 2 facturas | adm, sup | Los 3 vehículos dejan de figurar "sin factura cargada"; la orden de pago se imputa sola, un comprobante y un solo aviso; el pago factura por factura sigue disponible. |
| **Remito interno con 32 líneas** (libro de remitos: ~32 líneas por remito) | Un vehículo `ZZ020ZZ` con 32 piezas desarmadas listas para viajar al depósito | log (Entrega 2) | Mover las 32 genera **un** remito con 32 líneas, cada una con RP, oblea si tiene, estado y origen; en destino se confirma pieza por pieza; las que no llegan quedan como faltante. |
| **Pieza sin precio** (listado de precios: ~78 de 111 piezas sin precio) | Piezas en stock sin precio en la lista | ven (Entrega 3), sup | La consulta la muestra igual, "sin precio sugerido" y sin romper; el vendedor **pide** el precio desde la venta y no lo puede cargar (403); lo carga quien tiene `ventas.modificar_precios` (sup) con modelo, versión y año, y queda para la próxima. |
| **Vehículo sin fotos** | Caso `ZZ030ZZ` sin ninguna foto | pre, ven | En la recepción el receptor marca todo lo roto (§6.2); en la consulta la pieza aparece sin foto, sin error. |
| **Vehículo partido chasis / cabina** (D-281, D-288, D-307) | Camión `ZZ040ZZ` con un solo RP, chasis en el depósito y cabina en otro lugar, piezas de la cabina identificadas una por una y un zócalo puesto en el chasis | log, ven | En el stock se ven tres grupos (sueltas, chasis, cabina); cada estructura con su ubicación; mover el chasis mueve sus piezas puestas; el RP es uno solo. |
| **04CAM con dos formularios** (§6.1) | Caso `ZZ050ZZ` tipo 04CAM con formulario de chasis y formulario de motor | adm, ven | Se distinguen cuál es cuál; al cargar el caso el motor genera stock **con documentación propia** (sin oblea del ente); el resto sale sin documentación. |
| **Caso anulado conservando su RP** (§6.1) | Caso RP `900005` anulado con motivo y autorización | adm, sup | El RP `900005` no se vuelve a asignar (el próximo alta es el siguiente del correlativo); el caso sale de las listas de trabajo y sigue visible con su pago y su factura. |
| **Sector lleno** (§6.2) | `Garrafas A1` con tope 2 y 2 vehículos | pre, log | El sector no se puede elegir; mover uno afuera lo libera; marcar "listo para compactar" **no** lo libera. |
| **Vehículo "por identificar"** (§6.2) | Ningún caso con dominio `ZZ099ZZ` | pre (lo registra), adm (lo completa), sup (lo ve señalado) | Se registra con foto, dominio, ubicación y comentario, **sin RP**; aviso a administración; señalado a supervisión. El RP se asigna recién cuando administración completa el alta. |
| Caso complicado | `ZZ060ZZ` marcado | pre, log, sup | No admite desarme ni compactación hasta levantar la marca; solo el permiso protegido la levanta. |
| Trámite sin finalizar | `ZZ070ZZ` IPV en semáforo blanco con piezas pendientes de habilitación | ven, adm | La pieza se ve con "pendiente de habilitación" y el paso del trámite; no se factura ni entrega; señar o desarmar pide aprobación del supervisor. |
| Alarma de los 365 días | Trámites con `fecha_fin_tramite` = hoy − 280 días (faltan 85), hoy − 340 (faltan 25) y hoy − 10 | adm | Con el valor inicial 90/30: el de 85 entra en "por vencer" con el **primer** aviso; el de 25 está en "por vencer" con el **segundo** aviso; el de hoy − 10 queda en "puede esperar". Los avisos salen al correr el scheduler de la instancia. |
| Reiterativo del 04D | 04D enviado hace 6 días hábiles sin aprobación | adm | Aviso, pide confirmar antes de reenviar, queda en la pantalla propia de reenvíos. |
| Vehículo en tránsito con RP | `ZZ080ZZ` con RP, en un depósito de terceros | adm, log | Se ve dónde está parado y desde cuándo. |
| 08 recibido | `ZZ090ZZ` tipo 08 | pre | Se recibe sin cargar piezas al stock. |
| Vehículo no apto | `ZZ091ZZ` con trámite sin condiciones | pre | Se recibe y se ubica igual, con su motivo. |
| Batea de 3 con costo indivisible | Traslado de 3 vehículos por $100.000,00 | adm | Reparto en partes iguales; la suma da exacto el total (§2.1). |
| Stock de obleas bajo | Compra de 50 obleas IPV, 45 asignadas | adm | Muestra compradas, asignadas y **el número de cada disponible**; avisa bajo el nivel calculado. |
| **Listado diario de ventas del sistema viejo** (forma del listado "Piezas Vendidas": pieza, marca, modelo, submodelo, oblea, ubicación, RP, tipo de stock) | Un listado ficticio con: una fila con oblea `0009900007` (cruza sin ceros), una sin oblea por RP + pieza, cuatro cubiertas del mismo RP (cruza con más de una), una fila que no cruza; al día siguiente el mismo listado sin una fila ya descontada | sis (`importacion.ejecutar`; a otra persona se le suma por ajuste puntual desde el panel; Administración sin el ajuste es rechazada) | Se descuentan solo las que cruzan con una sola pieza; las ambiguas y las que no cruzan quedan en la lista para resolver a mano; subir el mismo archivo dos veces no descuenta dos veces; la fila que desaparece ("Recuperar Venta") devuelve la pieza. |
| **Costo en dólares** (fuente: Banco Nación) | Doble de la fuente con: cotización del día; un sábado sin cotización; la fuente caída | adm | Medio compra/venta del día del pago; el sábado toma el último hábil anterior y lo marca; con la fuente caída queda "cotización pendiente" y admite carga manual marcada como manual. Nunca un valor inventado. |
| **Seña pedida y seña tomada** (Entrega 3) | Una seña pedida por el vendedor sin cobrar; otra cobrada en caja; otra por transferencia | ven, fac, adm | La pedida **no** reserva la pieza ni marca la orden; la cobrada en caja reserva 15 días y marca "señada"; la de transferencia queda tomada y **pendiente de acreditar** hasta que administración la confirma. |
| **Comprobante que cubre menos de lo documentado** (Entrega 3, invariante 7) | Venta cobrada entera con tarjeta y facturada por un porcentaje | fac | Antes de emitir muestra la diferencia y exige confirmarla; sin confirmar no se emite; confirmada, se emite y queda quién, cuándo y por cuánto. No pide superior. |
| Recurso de otra sucursal / área | Una operación de la sucursal 2; un caso del área Compras | fac, ven, sup | Fuera de alcance → 404 (IDOR); Facturación **consulta** la otra sucursal pero no factura en ella (§5.1). |

Cada `E2e<Rol>Seeder` siembra solo lo que usan las historias de ese rol, para que la base sea chica y el reset tarde segundos.

---

## 6. QC por entrega

**QC no mira el código: mira lo que se entrega**, en staging, con datos ficticios parecidos a los reales (los de §5 más el volumen de §2.5), en computadora y en celular. **Sin QC aprobado no hay entrega.**

Qué verifica, en este orden:

1. **Cada regla del documento de las secciones de la entrega**, una por una, desde la matriz de trazabilidad: ✅ / ❌ con evidencia. No se agrupan reglas para "ahorrar".
2. **La prueba de aceptación del §11** de esa entrega, como la va a correr el cliente (Entrega 1: diez vehículos de punta a punta; Entrega 2: un día completo de pedidos; Entrega 3: un día completo de facturación contra la homologación de ARCA).
3. **Los criterios de §12** que esa entrega ya permite verificar.
4. **Lo que no se construye** (D-304: ninguna pantalla permite poner la oblea de una pieza en otra; nada de §9 apareció).
5. **El lenguaje del cliente** en toda pantalla, aviso, correo e impreso: sin códigos internos, sin "en negro", sin "Ruta 3".
6. **Cada pantalla del Anexo C** de la entrega contra su sección (manda el texto cuando el boceto discrepa).

Formato de `docs/qc/entrega-N.md`:

```markdown
# QC — Entrega N — <nombre> — <AAAA-MM-DD>

- **Versión en staging:** <sha / tag> · **Datos:** juegos e2e + volumen (3.500 vehículos)
- **Resultado:** ✅ APROBADA | ❌ NO APROBADA (<n> reglas en ❌)

## Reglas del documento
| Sección | Regla | Pantalla | Computadora | Celular | Resultado | Evidencia |
|---|---|---|---|---|---|---|
| 6.1 | R-6.1-01 El RP es correlativo, único, sin reinicio | C.1 Alta del caso | ✅ | n/a | ✅ | `qc/evidencia/entrega-1/R-6.1-01.png` |

## Prueba de aceptación del §11
<pasos tal como los hará el cliente, cada uno ✅/❌ con evidencia>

## Criterios de §12 que aplican
| # | Criterio (textual) | ✅/❌ | Evidencia |

## Lo que no se construye
- [ ] Ninguna pantalla reasigna una oblea · [ ] Nada de §9

## Lenguaje del cliente
<capturas revisadas; hallazgos>

## Hallazgos
| # | Impide operar / Ajuste | Regla | Qué pasa | Evidencia |

## Firma
QC: <fecha> · Los 12 usuarios en cada módulo: `qa/puertas/<modulo>.md` · Historias de los 8 roles: `qa/corridas/<fecha>-entrega-N.md`
```

Los hallazgos se separan como el §11 del documento: lo que **impide operar** frena la entrega; los **ajustes** van a la iteración siguiente.

---

## 7. Dudas de QA

Todas resueltas: ver `docs/dudas.md` (QA-01…QA-06 cerradas y aplicadas en este plan).
