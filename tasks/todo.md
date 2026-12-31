# Sprint 0 — Aval Autopartes (NS-2026-039)

Fuente: `C:\NexoSmart\Projects\avalautoparts\docs\handoff\2026-12-18-prompt-desarrollo-etapa-1.md`.
Objetivo: dejar todo listo para que Juani apruebe arquitectura y modelo de datos **antes** de escribir código de negocio.

## Plan
- [x] Leer el documento v2.1 completo (881 líneas) y las decisiones corregidas (D-276…D-309)
- [x] Clonar los dos repos (vacíos)
- [x] ADR-001 glosario (contrato de nombres para todo el equipo)
- [x] Backend: base Laravel, seguridad por defecto, Sanctum SPA, módulos vacíos, CI, `supervisor:sync`, bases `avalautoparts` / `avalautoparts_testing`
- [x] Backend: `/bug-report setup` (`/health`, `/errors`, canal `errors`, `ERRORS_TOKEN`, `.claude/bug-report.json`)
- [x] Frontend: base React + Vite + TS strict, TanStack Query, router con guards por permiso, Vitest, Playwright, CI
- [x] `docs/arquitectura.md` + ADR iniciales (módulos, capas, permisos, ARCA, offline / tiempo real, archivos)
- [x] `docs/modelo-datos.md` (ERD + diccionario)
- [x] `docs/historias/<rol>.md` + `docs/qa/matriz-roles-modulos.md`
- [x] `docs/backlog.md` (Entrega 1 detallada)
- [x] `docs/qa/plan-de-pruebas.md` (protocolo de roles en paralelo) + `docs/qa/matriz-trazabilidad.md`
- [x] `docs/deploy.md` — staging: **bloqueado por servidor** (decide Juani)
- [x] `docs/dudas.md` consolidado
- [x] Revisión cruzada (consistencia entre docs)
- [x] Presentación a Juani y aprobación de arquitectura + modelo de datos (gate antes de código de negocio)

## Revisión
- **Código:** backend Laravel 13 (lint, Larastan 8, 175 tests / 2782 assertions verdes; /api/health y /api/errors probados con curl) y frontend React 19 + Vite 8 (typecheck, lint, 17 Vitest, 4 e2e, build) en main.
- **Facturación:** por la API pública de Cuonti (ADR-005). Las dos brechas (punto de venta por comprobante y NC por renglones) quedaron en producción de Cuonti el 18-dic.
- **Dudas:** 58 levantadas, **0 abiertas**, todas resueltas contra el material de Aval con cita (`docs/dudas.md`). Las resoluciones ya están aplicadas a historias (179), backlog, modelo, arquitectura, ADR-004/006/007/008/009 y QA.
- **Cambios de fondo por las resoluciones:** invariante 7 avisa y pide confirmación registrada (no bloquea, §6.7); oblea única por su número **sin ceros a la izquierda**; venta del vehículo entero = Administración; importación por planilla y por entrega; franja horaria = unión.
- **Riesgo de plazo:** la E1 estimada (~90 días-línea) no entra en 3 semanas; recortes R0–R6 en el backlog, R2 y R6 solo con acuerdo escrito de Aval.
- **Staging = servidor 9** (Juani, 18-dic). **Pendiente:** servidor de producción; OK de recursos de QA (4 runners) y Workflow; poppler-utils + Imagick en servidores; aprobación del Sprint 0.

---

# Línea A — Identidad (tramo previo de E1: IDE-01, IDE-03, IDE-09 + infraestructura común)

## Plan
- [x] Kernel común: `Actor`, `ReglaDeNegocioException`, catálogo de permisos por módulo (`ModuleServiceProvider::permisos()`), parámetros por módulo (`parametros()`), etiquetas de estado, feriados, borradores
- [x] Predio mínimo para la sucursal de la sesión: `ubicaciones` + contrato `Ubicaciones` (las 5 ubicaciones)
- [x] Identidad: áreas, permisos, roles, rol_permiso, rol_user, ajustes, user_area_admin, user_ubicacion, registro_actividad
- [x] `PermisoResolver` cacheado (versión global), middleware `permiso:`, `Gate::before`
- [x] IDE-01: login (usuario/correo + contraseña + sucursal), throttle, cambiar sucursal, /me, logout, recuperación por correo (cola), Mi cuenta (contraseña, cerrar otras sesiones), turno
- [x] IDE-03: matriz (ver/guardar), roles (crear/dividir/combinar, fijo, borrar), protegidos, ver precios en Resources, cobertura de rutas
- [x] IDE-09: parámetros (lectura cacheada + edición con historial), etiquetas editables, borradores con versión
- [x] Seeders: catálogo (idempotente), parámetros, matriz inicial (una vez), e2e (no productivo)
- [x] Front: entrar, sucursal, recuperar, Mi cuenta, guard + menú por permiso, panel de matriz, hook de borradores

### Revisión Línea A (2026-12-18)
- Backend: lint OK, Larastan 0 errores, 245 tests / 3002 assertions en `avalautoparts_testing`.
- Frontend: typecheck/lint OK, vitest 45, build OK, Playwright 20 (API simulada con `page.route`).
- Pendiente: E2E contra el backend real; dudas DH-20 y las del boceto del celular (sin sucursal).

---

# Línea D — Predio y Stock (E1-PRE-01…10, E1-STK-01…05)

## Plan (orden de backlog §4.1)
- [x] T1 · PRE-01 zonas y sectores con tope propio, funciones editables, depósitos de terceros · STK-01 modelo de pieza (+ estanterías STK-05, proyección del mostrador)
- [x] T2 · PRE-02 recepción: buscar el caso, apto / no apto, ubicar (provisoria incluida), tope que no deja elegir un sector o zona llenos · PRE-09 base fuera de línea (uuid del celular = reenvío sin duplicar)
- [x] T3 · PRE-03 piezas sugeridas al recibir (08 sin piezas) · PRE-05 por identificar · PRE-06 cambio de ubicación · PRE-07 ocupación celular / computadora · PRE-04 lista del día
- [x] PRE-04 fotos de la recepción
- [x] T4 · STK-02 consulta del mostrador (+ medición p95 con volumen) · STK-03 ficha · STK-04 confirmar por tandas · STK-05 estanterías · PRE-08
- [ ] PRE-10 foto y voz (pantalla) · foto en el mostrador, la ficha y la confirmación · oblea y paso del trámite (Línea C)
- Contracts que consume y todavía no existen: Casos (`CasoLookup`, `RegistrarCasoPorIdentificar`) y Tramites (`PiezasEsperadasDelCaso`, `AptitudDelCaso`, `ObleasDePieza`): interfaz + doble en los tests.

# Estado al cierre del 23-dic-2026 (para retomar desde cualquier máquina)

## Regla de terminado
Un módulo está terminado cuando pasa la **puerta** (`npm run puerta -- --modulo=<m>` en el front): los 12 usuarios de prueba en cada acción del módulo, en llamadas, pantallas e historias, sin FALLA ni «sin probar». Lo esperado sale de la matriz de roles y las historias (`docs/qa/puertas/esperado/*.json`), nunca del código. Recién ahí va a staging. Una sola puerta a la vez en la máquina (candado MySQL `puerta-e2e`, no respeta el orden: los turnos se coordinan).

## Estado por módulo
| Módulo | Puerta | Dónde está |
|---|---|---|
| Trámites | **Pasó** (12/12 historias). Faltan re-correr solo las filas de inicio y menú | main |
| Casos + 08 | **Pasó** (casos 18/18, casos08 6/6; 2 historias de E2 aparte) | main; mejoras del barrido del backlog en `feat/e1-casos` / `feat/e1-casos-ui`, sin suite completa |
| Avisos | Verificado completo; falta la puerta con los 12 usuarios | main |
| Identidad | Llamadas 0 FALLA; pantallas con arreglos sin terminar de verificar | `wip/linea-a-identidad` (front) |
| Predio y Stock | Decisiones de permisos aplicadas; falta la puerta | `feat/e1-predio-stock` / `feat/e1-predio-stock-ui` |
| Importación | **Pasó** (30-dic: llamadas 0 FALLA, pantallas 0 FALLA, H-SIS-15 1/1). Los importadores de casos, stock, posiciones y ventas esperan el export real de Aval | main |

## Próximo paso, en orden
1. Decidir el inicio de Facturación en E1 (sus pantallas son de E3; DN-42 la dejó sin mostrador) antes de la puerta de Identidad.
2. Turno de máquina: Identidad (verificación + puerta) → Avisos (puerta) → Predio y Stock (merge de main, suite, puertas) → Trámites (filas de inicio y menú).
3. Casos: verificar uno a uno el barrido del backlog, CAS-16 c1 (apto y lugares libres en logística, por contrato de Predio) y CAS-02 c6 (ubicación desde el alta), suite completa y a main.
4. Decisiones técnicas pendientes de Casos (buscar primero en los documentos de Aval): transferencia directa al comprador con la espera vencida; exención rechazada vs. otorgada para el mantenimiento de 90 días; imagen de la factura del proveedor obligatoria (CAS-09 c2); comprobante de la orden de pago (CAS-10), hoy adjunto; el export no incluye anulados; aviso previo a cada cuota sin valor de parámetro.
5. Staging (servidor 9, carpeta `aval`, procedimiento en `docs/deploy.md` §6): **pendiente de que Juani decida** si se suben ya los módulos que pasaron o todo junto. Avisar antes de entrar (Duo). Antes: comprobar la versión de Node del servidor (algunas dependencias piden 24.15+), probar fotos HEIC reales, revisar el scheduler y el worker de avisos, resembrar los usuarios e2e, medir la búsqueda del mostrador.

## Para Juani / Maxi
- Pasar a privados los repos de GitHub (y después configurar una deploy key de solo lectura en el servidor).
- Destrabar la facturación de GitHub: el CI no corre.
- Rotar las passphrases SSH y la contraseña de MySQL que figura en un comentario de nginx del servidor 9.

## Para pedir a Aval
**Aval firmó el 30-dic-2026.** Juani: al cliente solo se le piden archivos; lo configurable (días, montos, textos, mails, permisos, listas) lo cargan ellos desde el sistema, y las reglas abiertas quedan con el valor de arranque ya elegido en `docs/dudas.md`.

Revisado contra el material del cliente el 29-dic-2026 (`avalautoparts/docs/referencias` y `reuniones`). Las 111 piezas ya están (`referencias/2026-08-22-catalogo-sistema-actual/piezas-tildadas.md`), no se piden. Los 3 libros de actas exportados (compras, remitos internos, ventas) ya están en `referencias/2026-08-25-entregables-cliente/`. Drive sin revisar: falta autorizar el conector.

Exportación real de maestros, casos 04D y lista de stock, y la grilla de mensajes del tracking (hoy solo tenemos la estructura); el catálogo de piezas en Excel (prometido, no llegó); planilla de posiciones (pedida 3 veces); «Piezas vendidas»; stock inicial de obleas (series y cantidades: solo hay 3 fotos); dirección del registro y texto del reiterativo; código de inscripción (o su letra de categoría) para la declaración jurada; días para reclamar facturas; dólar billete o divisa; plazos de los 08 y umbral de la exención; con cuántos días de anticipación avisar el vencimiento de cada cuota de patente (DN-60); qué hacer cuando vence la espera de un 08 sin factura, si la venta directa posterior se sigue permitiendo (DN-55); qué pasa con el mantenimiento si la exención de patentes se rechaza (DN-56, con DN-28); datos del seguro de flota y forma de pedir la denuncia de venta; si un cambio de municipio cuenta como otra jurisdicción; lista corta de piezas no recuperables que se stockean; textos de los avisos nuevos (orden de pago, factura faltante, caso anulado); qué vehículos llevan patente pintada; unas 30 planillas firmadas escaneadas.

## Máquina local
- MySQL de Laragon se arranca a mano: `mysqld.exe --defaults-file=C:/laragon/bin/mysql/mysql-8.4.3-winx64/my.ini` (tarda ~2 min).
- 4 núcleos: suite en 2 grupos como máximo, nada pesado durante una puerta.
- Quedaron dos `php.exe` ajenos (un `php -r` con PDO y un `composer dump-autoload`): averiguar de quién son antes de tocarlos.

---

# Línea B — Casos: verificación del barrido, CAS-16 c1, CAS-02 c6 y decisiones (28-dic)

## Plan
- [x] Criterio por criterio de E1-CAS-01…16 y E1-C08-01…08: test o fila de la puerta que lo prueba; sumar test donde no había
- [x] CAS-02 c6: «Dónde está hoy» en el alta (opcional), la ficha, la bandeja y logística lo muestran hasta que sale el primer tramo
- [ ] CAS-16 c1: apto y lugares libres en logística — diseño aprobado (contrato declarado por Casos, implementado por Predio, aptitud en lote). **Esperar a que Predio esté en main**; después interfaz + implementación en Predio + binding, con tests (el lead avisa a la Línea D)
- [x] Decisiones DN-55…DN-60 en `docs/dudas.md`; DN-55 (a): se acepta y se apaga la marca; DN-56 (a): queda como está; las dos como §8 para pedir a Aval
- [x] Pint, Larastan, eslint, tsc, vitest de Casos y Casos08
- [x] Tests del backend de lo tocado
- [x] `ProcesadorFotosTest` con Imagick (carga de la Línea D: `PATH` con `scratchpad/lineaD/imagick` en formato /c/… y `PHP_INI_SCAN_DIR` a su `conf`; probado que carga y lee HEIC), en el turno
- [x] Suite completa (947 tests, 0 fallas, 1 salteado: generar HEIC de prueba) y verif del front (tsc, eslint, prettier, vitest 360, build, Playwright 97)
- [x] A main (backend 75d28ff, front dc0a994) y puertas: casos 18/18 historias, casos08 6/6, 0 FALLA

# Estado al cierre del 28-dic-2026
- **Staging:** no se sube nada hasta que el cliente firme (Juani, 28-dic). Seguir aprobando módulos.
- **Aprobados (puerta completa, 12 usuarios):** Identidad (llamadas y pantallas 10:57, historias 18/18 12:28), Avisos (13:32), Casos y casos08 (14:31 y 14:40, con el barrido del backlog). Trámites aprobado el 23; faltan sus filas de inicio y menú.
- **Predio y Stock (Línea D):** arrancó su turno el 28 a la tarde y se cortó. Ver los commits de `feat/e1-predio-stock` y `feat/e1-predio-stock-ui`. Próximo: traer main, suite, a main y puertas predio y stock. Después, la fila del inicio de Identidad con el acceso de ubicar en el depósito (H-LOG-01).
- **Después de Predio en main:** CAS-16 c1 (Línea B): contrato `PredioParaLaLogistica` declarado por Casos e implementado en Predio (aptitud en lote y lugares libres).
- **Antes de staging:** una corrida completa final de todos los módulos sobre el mismo commit, así cada módulo tiene un informe «PASÓ» de lo que se sube.
- **MySQL local:** arrancarlo con PowerShell `Start-Process` (desacoplado). Lanzado desde bash en segundo plano, lo mata la limpieza por falta de memoria.

## Estado al cierre del 29-dic-2026
**Aprobados con los 12 usuarios (en main, front `25ff1f3`, backend `2846e25`):** Identidad, Avisos, Casos, 08, Predio, Stock y Trámites. Suite 982 tests, 0 fallas. CAS-16 c1 hecho (apto/no apto y lugares libres en logística, contrato `PredioParaLaLogistica`). DH-36: H-LOG-22, H-SUP-28, H-VEN-27 y H-LOG-21 van a la entrega donde se construyen.

**Falta: Importación** (único módulo de la E1 sin aprobar). Rama backend `feat/e1-importacion` (`6a01156`, WIP: contexto de corrida, avisos por fila, filtro por fecha; faltan sus tests). Rama front `feat/e1-importacion-ui` sin commits todavía. Ojo: la rama trae cambios a `tasks/todo.md`; al mergear, conservar esta sección.

Orden para retomar:
1. Tests del WIP de `6a01156`.
2. API + pantalla «Herramienta de importación» (subir Excel, vista previa, confirmar) con `importacion.ejecutar` (H-SIS-15, E1-IMP-06 crit. 1).
3. E1-IMP-03, 04, 05 con fixtures inventados según `avalautoparts/docs/referencias/2026-08-28-sistema-cero4d/estructura-sistema.md`.
4. E1-IMP-07 y 08 con las decisiones de abajo.
5. Ensayo local con los libros de actas reales (`avalautoparts/docs/referencias/2026-08-25-entregables-cliente/`): solo conteos, nunca al repo ni a logs/informes; no tienen la forma de ningún importador de la E1, sirven para lector grande y normalización.
6. `docs/qa/puertas/esperado/importacion.json` desde la matriz e historias, puerta con los 12 usuarios, gate a main.
7. Corrida final de todos los módulos sobre un mismo commit: recién antes de staging.

Decisiones del 29-dic (anotadas en `docs/dudas.md` DN-61, DN-62 y DN-74):
- **E1-IMP-07** (carga diaria de ventas, quién sube y quién resuelve lo que no cruza): `importacion.ejecutar` (Sistema de arranque, el resto desde el panel), sin permiso nuevo. Corregir `plan-de-pruebas.md:411` a la matriz; anotar como §8 junto a DN-01 (citas backlog:929, plan:411, matriz:262). En la puerta Administración sale «rechazado bien».
- **E1-IMP-08** (desde qué número sigue el RP): paso «día del cambio» de la herramienta con `importacion.ejecutar`; rechaza un número ≤ al mayor RP cargado y queda en la actividad (antes/después, quién, cuándo). TÉCNICA, cita E1-IMP-03 crit. 3.

**Nada se le pide a Aval hasta que firme** (ni archivos ni decisiones), y staging también espera la firma. El Drive de Juani son las mismas 8 carpetas que ya están en `avalautoparts/docs/referencias`.

### Pedido final al cliente (30-dic-2026, solo esto)
1. Exportación a Excel del sistema actual: marcas y modelos, clientes, casos 04D, stock.
2. Excel de posiciones de los vehículos por sector.
3. Un ejemplo del listado de piezas vendidas de un día (formato de la carga diaria, sdr:498).
4. Obleas sin usar, con su número.
5. 4 o 5 planillas firmadas escaneadas.
Lo demás (catálogo, 111 piezas, libros de actas) ya está; lo configurable lo cargan ellos desde el sistema.

---

# Línea D — Importación E1 (29-dic)

Decisiones del coordinador: P1 = A (la carga diaria usa `importacion.ejecutar`; Administración «rechazado bien»); P2 = A (el día del cambio es un paso de la herramienta).

## Plan
- [x] Herramienta: contexto de la corrida (predio, quién), avisos por fila, filtro por fecha (filas omitidas), con sus tests
- [x] API `importacion/*` con `importacion.ejecutar`: tipos, subir (vista previa), corridas, filas, aplicar (sincrónico, fila por fila), rechazos CSV
- [x] E1-IMP-03 casos y vehículos (`cero4d_casos`): ficha, RP sin renumerar, tipo, estado, trámite en su estado; filtro por fecha
- [x] E1-IMP-04 stock (`cero4d_stock`): oblea normalizada sin ceros, conflictos al informe, estanterías por nombre, código interno, Tipo Stock crudo
- [x] E1-IMP-05 posiciones por sector (`posiciones_sector`), predio por predio, con las piezas sugeridas del catálogo
- [x] E1-IMP-07 listado diario de ventas (`ventas_sistema_viejo`): cruce por oblea o RP+pieza, pendientes a mano, idempotente, «Recuperar Venta»
- [x] E1-IMP-08 día del cambio: el RP sigue desde un número mayor al último cargado, con actividad
- [x] Pantalla «Herramienta de importación» (front) con sus tests
- [x] Ensayo local con los libros de actas reales (solo conteos), base `_testing` descartable
- [x] `dudas.md` (MIGRACIÓN / TÉCNICA / DN-01), `plan-de-pruebas.md:411`
- [x] Puerta: `esperado/importacion.json`, escenarios, pantallas, historia H-SIS-15; suite, puerta, gate a main

## Estado al cierre del 30-dic-2026
**Entrega 1 completa y en staging.** Corrida final de los 8 módulos con los 12 usuarios, 0 FALLA y 0 sin probar en todos: identidad (18/18 historias), avisos, casos, casos08, predio, stock, trámites, importación. Front `40d18cc` (identidad en `9bfcc69`, que solo corrige la prueba del menú de Sistema), backend `01949fa`. Resúmenes en `docs/qa/puertas/*.md`.
Staging (servidor 9): backend `01949fa`, front `9bfcc69`, health 200, 9 procesos de fondo andando, 12 usuarios de prueba. Las migraciones con triggers se corren con root (ver `docs/deploy.md` §6.1). Los 3 errores de `/errors` del 30-dic son de esa migración fallida, ya resuelta.
Pendiente:
- Archivos del cliente (lista de 5 arriba) → ajustar los importadores al formato real y repetir la puerta de Importación.
- Detalles de migración: trámites migrados sin fecha de recepción del vehículo; obleas migradas sin trámite.
- Playwright `sin-conexion.spec.ts` en celular falló una vez con la suite completa (pasa solo).
- `/bug-report` contra staging cuando haya uso real.

### Entrega 2 arrancada (30-dic-2026)
- Línea F, Órdenes (E2-ORD-01→05, 09, 13): worktrees `_lineaB`, ramas `feat/e2-ordenes` / `feat/e2-ordenes-ui`.
- Línea G, Stock del depósito (E2-STK-01, 07, 02, 03, 04): worktrees `_lineaC`, ramas `feat/e2-stock-deposito` / `feat/e2-stock-deposito-ui`.
- El estado de cada una queda en el `tasks/todo.md` de su rama.
- Staging: falta confirmar o poner la contraseña de los usuarios de prueba (`E2E_PASSWORD` del `.env` del servidor; la local no coincide) para pasárselos al cliente; mejor crear usuarios con sus nombres desde Usuarios.
- **Coordinar F y G antes de seguir:** las dos tocaron Stock para lo mismo. F hizo `SacarPiezaDelVehiculo` y `AjusteDeStockPorRechazo` (en `feat/e2-ordenes`); G hizo el contrato `Stock\Contracts\DesarmeDePiezas::desarmada` (en `feat/e2-stock-deposito`). Queda uno solo, el de G, que es el dueño de Stock; F lo llama. El ajuste por rechazo («Aprobar el ajuste / Rechazarlo», boceto 44) lo arma F dentro de E2-ORD-04, usando un contrato de Stock.
- F: el Buscador con `ordenes.rechazar` va por migración de datos (la matriz inicial solo corre en una base sin roles; staging ya tiene roles).
- F no tiene tests todavía; G tiene B1+B2 con tests pero sin la suite completa.

---

# Línea F — Entrega 2 · Órdenes (backend al 31-dic)

Rama `feat/e2-ordenes` (worktree `avalautoparts_backend_lineaF`), con `origin/main` y `origin/feat/e2-stock-deposito` (`8df9f4a`) mergeados. Tests del módulo: `vendor/bin/pest -c phpunit.linea.xml tests/Modules/Ordenes`. Suite: `TEST_GRUPOS_PREFIJO=b TEST_GRUPOS=2 composer test:grupos`.

## Hecho (backend, con tests)
- [x] E2-ORD-01 consulta al buscador: hilo con foto y tiempo de respuesta, al buscador de donde está el vehículo, cerrar o pedir el desarme
- [x] E2-ORD-02 orden de desarme: estados, encaminada por ubicación y área, «esperando el auto», dirigida a una persona, la orden sigue al vehículo, una sola abierta por pieza, bloqueos (Caso Complicado, anulado, 08)
- [x] E2-ORD-03 Mi trabajo de hoy (buscador y desarmador): tomar, marcar lista (Stock: `DesarmeDePiezas::desarmada`)
- [x] E2-ORD-04 rechazo con motivo; ajuste de stock con aprobación sobre `faltantes` / `ajustes_stock` de la Línea G
- [x] E2-ORD-05 «cliente esperando» con límite por vendedor y autorización
- [x] E2-ORD-08 tablero: reasignar, órdenes demoradas y aviso por demora al vendedor (la demora cuenta tiempo de trabajo, DN-98)
- [x] E2-ORD-09 condición de entrega en la orden y en la consulta
- [x] E2-ORD-10 aviso «llegó a tu sucursal» (escucha `Stock\Events\PiezaRecibidaEnDestino`)
- [x] E2-ORD-11 desarmar con el trámite sin finalizar, con autorización
- [x] E2-ORD-13 el buscador confirma la pieza sugerida desde la consulta
- [x] Buscador con `ordenes.rechazar` en bases que ya tienen roles: migración de datos idempotente (`Identidad/Database/Migrations/2026_12_31_100000_…`)
- [x] `docs/dudas.md` DN-83…DN-89 y DH-37…DH-40; matriz, README de Órdenes y de Stock, glosario

## Pendiente
- [x] E2-ORD-07 pedido de movimiento a las grúas (rama `feat/e2-ordenes-resto`, DN-110)
- [x] E2-ORD-06 aviso de stock existente con equivalencias (DN-111 a DN-113, DH-41)
- [x] E2-ORD-12 lista de los vehículos más desarmados (DN-114, DN-115)
- [x] E2-IDE-01 las tres autorizaciones de Órdenes en el mecanismo común, con la orden enlazada en los dos sentidos (DN-116)
- [x] Ajustes para el front: `pedido/opciones` con `ordenes.consultar`, autorizaciones pendientes en la respuesta del pedido, palabras de estados y motivos (DN-117, DH-42)
- [ ] `docs/qa/puertas/esperado/ordenes.json`, escenarios y puerta de 12 usuarios
- [ ] Front `feat/e2-ordenes-ui`
- [x] Decidido por el lead (31-dic) y construido: la pieza con un ajuste por rechazo esperando aprobación no se vuelve a pedir (DN-97); la demora cuenta solo tiempo de trabajo (DN-98); el control de faltantes lleva a la aprobación del ajuste (DN-99). Registradas además DN-96 y DN-100 a DN-103
- [x] Cierre de ese lote: suite completa `TEST_GRUPOS_PREFIJO=b TEST_GRUPOS=2 composer test:grupos` → 1335 tests, 9602 assertions, 0 fallas, 9 salteados (Imagick); Pint y Larastan nivel 8 en verde

## Toque a Stock (aditivo, archivos nuevos)
- `Stock/Contracts`: `PiezasParaDesarmar` + `PiezaParaDesarmar` (lectura), `AjusteDeStockPorRechazo` (`pedir` / `aplicar` / `descartar`), `ConfirmacionDePiezas`; sus implementaciones en `Stock/Infrastructure/Contracts`.
- `StockServiceProvider`: tres `bind` agrupados bajo «Lo que usa Órdenes» y sus `use`. Sin tablas nuevas en Stock.
- Decisiones del lead (31-dic): `PiezaParaDesarmar` suma `ajustePendiente` / `esperaAjusteDeStock()`; `AjusteDeStockPorRechazo::pedir` recibe el uuid del pedido de autorización (quinto argumento, opcional); migración `2026_12_31_620000_add_autorizacion_uuid_to_faltantes` (una columna, `faltantes.autorizacion_uuid`, nullable); `FaltantesQuery::listado` devuelve dos campos más.

## Endpoints de Órdenes (prefijo `/api/v1`, sesión Sanctum, respuesta `{ data, message, errors }`)

Fuera del alcance de la persona → 404. Sin el casillero → 403. Regla de negocio → 422 `{ errors: { regla, detalle } }`.

| Método · ruta | Permiso | Envía | Devuelve |
|---|---|---|---|
| `POST ordenes/consultas` | `ordenes.consultar` | `{ uuid, caso_uuid, pieza_catalogo_uuid, pieza_uuid?, texto }` | 201 `Consulta` |
| `GET ordenes/consultas?estado=abierta\|respondida\|cerrada` | `ordenes.consultar` \| `ordenes.responder_consulta` \| `ordenes.ver_todas` | — | paginado `Consulta[]` (sin `mensajes`) |
| `GET ordenes/consultas/{uuid}` | ídem | — | `Consulta` con `mensajes` |
| `POST ordenes/consultas/{uuid}/mensajes` | `ordenes.consultar` \| `ordenes.responder_consulta` | multipart `{ texto?, foto? }` (uno de los dos) | `Consulta` con `mensajes` |
| `POST ordenes/consultas/{uuid}/cerrar` | `ordenes.consultar` | — | `Consulta` |
| `POST ordenes/consultas/{uuid}/confirmar-pieza` | `stock.confirmar_pieza` | — | `Consulta` (`pieza.a_confirmar` en false) |
| `GET ordenes/trabajo-del-dia` | `ordenes.trabajar` \| `ordenes.responder_consulta` | — | `{ consultas: Consulta[], ordenes: Orden[], en_curso: Orden[], cliente_esperando: n, terminadas_hoy: n }` |
| `GET ordenes/pedido/opciones?caso_uuid=` | `ordenes.crear` | — | `{ vehiculo, donde_esta, ubicacion, bloqueo, piezas: [{ uuid, catalogo_uuid, codigo, descripcion, condicion_entrega, area, area_etiqueta, se_desarma_ahi, a_confirmar, con_documentacion, necesita_autorizacion, ya_pedida, ajuste_pendiente, pedible, motivo_no_pedible }], cliente_esperando: { usadas, limite }, sucursales_retiro: [{ uuid, nombre }], sucursal_retiro_uuid, personas: [{ uuid, nombre }] }` |
| `POST ordenes` | `ordenes.crear` | `{ uuid, pieza_uuid, cliente_esperando?, nota?, cliente_nombre?, sucursal_retiro_uuid?, dirigida_a_uuid?, consulta_uuid?, motivo_excepcion? }` | 201 `Orden` (repetir el `uuid` devuelve la misma) |
| `GET ordenes?estado=abiertas\|cerradas&caso_uuid=&demoradas=1` | `ordenes.ver_propias` \| `ordenes.ver_todas` \| `ordenes.trabajar` \| `ordenes.rechazar` | — | paginado `Orden[]` |
| `GET ordenes/{uuid}` | ídem | — | `Orden` |
| `POST ordenes/{uuid}/tomar` | `ordenes.trabajar` | — | `Orden` |
| `POST ordenes/{uuid}/lista` | `ordenes.trabajar` | — | `Orden` |
| `POST ordenes/{uuid}/rechazar` | `ordenes.rechazar` | multipart `{ motivo: rota\|no_era\|no_esta\|otro, comentario? (obligatorio con otro), foto? }` | `Orden` con `rechazo` |
| `GET ordenes/personas-que-desarman` | `ordenes.reasignar` | — | `[{ uuid, nombre }]` |
| `POST ordenes/{uuid}/reasignar` | `ordenes.reasignar` (+ ver la orden) | `{ persona_uuid: uuid \| null }` (null = al equipo) | `Orden` |

`Orden`: `{ uuid, estado (esperando_autorizacion|pedida|esperando_auto|en_desarme|lista|rechazada), abierta, demorada, area, area_etiqueta, cliente_esperando, pieza: { uuid, codigo, descripcion, condicion_entrega… }, vehiculo, ubicacion, sucursal_retiro, vendedor, cliente_nombre, dirigida_a, asignada_a, nota, consulta_uuid, esperando_autorizacion, pedida_at, en_desarme_at, lista_at, llego_a_sucursal_at, rechazada_at, rechazo: { motivo, motivo_etiqueta, comentario, foto: { uuid, url, url_miniatura }, corrige_stock, ajuste (pendiente|aplicado|no_aprobado), ajuste_etiqueta, autorizacion_uuid } | null }`. Las personas van como `{ uuid, nombre }`.

**Cambió el 31-dic (decisiones del lead):**
- `GET ordenes/pedido/opciones`, en cada pieza: `ajuste_pendiente` (bool: el rechazo de una orden la dejó esperando la aprobación de un superior), `pedible` (bool: false si `ya_pedida` o `ajuste_pendiente`) y `motivo_no_pedible` (string \| null: el texto para mostrar; null si se puede pedir). Vienen siempre.
- `POST ordenes`: regla nueva `pieza_con_ajuste_pendiente` (422, con el mismo texto en `errors.detalle`).
- `Orden.demorada` y `GET ordenes?demoradas=1` cuentan tiempo de trabajo: minutos dentro de la franja de los días hábiles. `pedida_at` sigue siendo el momento real: el «hace cuánto» del tablero no cambia.
- Parámetros nuevos (`GET parametros`, `PUT parametros/{clave}` con `parametros.editar`, como los demás): `ordenes.demora.horario_desde` (hora `HH:MM`, inicial `08:30`) y `ordenes.demora.horario_hasta` (hora, inicial `17:30`). `ordenes.demora.minutos_aviso` sigue en 120.
- `GET stock/faltantes`, en cada diferencia: `autorizacion_uuid` (string \| null: el pedido pendiente, solo con `origen: rechazo_orden` y `estado: esperando_aprobacion`; null en las demás y en las resueltas) y `puede_resolver_ajuste` (bool: hay pedido, quien consulta tiene `stock.aprobar_ajuste` y no es quien lo pidió). Con eso el front muestra «Aprobar el ajuste / Rechazarlo» y llama a `POST identidad/autorizaciones/{autorizacion_uuid}/aprobar|rechazar` (`motivo` al rechazar). No hay detalle de faltante ni otra ruta.
- Menú (front): la pantalla de trabajo es «Depósito» y la de configuración de la Entrega 1 pasa a «Estanterías» (DN-102). Inicio de Supervisión: Ocupación del predio, Bajas en trámite, Consulta de stock, Órdenes de desarme (DN-101).

`Consulta`: `{ uuid, estado, pregunta, pieza: { uuid, …, a_confirmar }, vehiculo, ubicacion, vendedor, buscador, creada_at, respondida_at, minutos_de_respuesta, cerrada_at, orden_uuid, mensajes: [{ uuid, autor, de_buscador, texto, foto, created_at }] | null }`.

Autorizaciones (endpoints comunes de Identidad: `GET identidad/autorizaciones/pendientes`, `POST identidad/autorizaciones/{uuid}/aprobar|rechazar` con `motivo` al rechazar): tipos `ajuste_stock_rechazo` (`stock.aprobar_ajuste`, no se apaga), `prioridad_sobre_limite` (`ordenes.autorizar_prioridad`, no se apaga) y el del desarme con trámite sin finalizar (`tramites.autorizar_excepcion`).

Avisos del módulo: `consulta_respondida`, `orden_dirigida`, `orden_lista`, `orden_rechazada`, `orden_demorada`, `orden_llego_a_sucursal`.

## Resto de Órdenes (rama `feat/e2-ordenes-resto`, desde `feat/e2-ordenes` `6a50920`)

**Endpoints nuevos**

| Método · ruta | Permiso | Envía | Devuelve |
|---|---|---|---|
| `GET ordenes/movimientos?estado=abiertos\|cerrados` | `ordenes.mover_vehiculo` \| `ordenes.ver_todas` | — | paginado `Movimiento[]` (por defecto los abiertos, el más viejo primero) |
| `POST ordenes/movimientos/{uuid}/tomar` | `ordenes.mover_vehiculo` | — | `Movimiento` (queda `tomado`, con quien lo tomó de responsable). 422 `pedido_ya_tomado` \| `pedido_cerrado` |
| `GET ordenes/mas-desarmados?page=&per_page=` | `ordenes.ver_todas` \| `casos.logistica` | — | paginado `[{ vehiculo: { caso_uuid, rp, marca, modelo, anio, ubicacion, donde_esta }, piezas: { total, puestas, desarmadas, en_deposito, entregadas, dadas_de_baja }, porcentaje_desarmado (0–100), ordenes_abiertas }]`, del más desarmado al menos |
| `GET stock/equivalencias?pieza_catalogo_id=&modelo_id=&buscar=` | `stock.consultar` \| `stock.consultar_todo` \| `stock.equivalencias` | — | paginado `Equivalencia[]` |
| `GET stock/equivalencias/opciones` | ídem | — | `{ piezas: [{ id, codigo, nombre }], modelos: [{ marca_id, marca, modelo_id, modelo }] }` |
| `POST stock/equivalencias` | `stock.equivalencias` | `{ uuid, codigo (≤20), pieza_catalogo_id, descripcion?, modelos: [{ modelo_id, anio_desde, anio_hasta, nota? }] (≥1) }` | 201 `Equivalencia` (repetir el `uuid` devuelve la misma). 422 `codigo_repetido` \| `pieza_inexistente` \| `modelo_inexistente` \| `rango_de_anios_invertido` \| `modelo_repetido` |
| `PUT stock/equivalencias/{uuid}` | `stock.equivalencias` | lo mismo sin `uuid`; `modelos` reemplaza la lista entera | `Equivalencia` |
| `DELETE stock/equivalencias/{uuid}` | `stock.equivalencias` | — | `{ uuid }` |
| `GET stock/mostrador/equivalentes?pieza_catalogo_id=&modelo_id=&anio=` | `stock.consultar` | los tres, obligatorios (ids enteros, como el mostrador) | paginado de filas del mostrador (misma forma que `GET stock/mostrador`): las piezas de **otros** modelos o años que comparten un código con ese vehículo |

`Movimiento`: `{ uuid, estado (pendiente|tomado|cumplido|cancelado), estado_etiqueta, abierto, vehiculo, origen, destino: { area, area_etiqueta, ubicaciones: [{ uuid, nombre }], llego_a }, ordenes_esperando, cliente_esperando, responsable, pedido_at, tomado_at, cerrado_at, es_mio, se_puede_tomar }`. «Dejar en destino» es el cambio de ubicación de Predio (`POST predio/vehiculos/{caso}/ubicacion`): al llegar, el pedido se cierra solo y las órdenes pasan a pedida.

`Equivalencia`: `{ uuid, codigo, descripcion, pieza: { id, codigo, nombre }, modelos: [{ marca_id, marca, modelo_id, modelo, anio_desde, anio_hasta, nota }] }`.

**Endpoints que cambiaron**

- `GET ordenes/pedido/opciones`: ahora entra con `ordenes.crear` **o** `ordenes.consultar`. Suma `puede: { consultar, pedir }` y, en cada pieza, `stock_existente: null | { cantidad, piezas: [{ uuid, rp, oblea, vehiculo: { marca, modelo, version, anio }, donde, equivalente (bool), codigo_equivalencia }] }` (hasta cinco).
- `POST ordenes`: campo nuevo `seguir_igual` (bool). Si hay stock existente y no viene en true → 422 `stock_existente` (mostrar el aviso y reenviar con `seguir_igual: true`). La respuesta trae `autorizaciones_pendientes` y el `message` dice si pasó el límite de «cliente esperando».
- `Orden` suma: `estado_etiqueta`, `aviso_stock_omitido` (bool), `movimiento: null | { uuid, estado, estado_etiqueta, responsable, pedido_at, tomado_at }` y `autorizaciones_pendientes: [{ tipo, accion, uuid }]` (vacío si no espera nada). `rechazo.motivo_etiqueta` y `rechazo.ajuste_etiqueta` ahora salen de las etiquetas editables.
- `Consulta` suma `estado_etiqueta`.
- `GET ordenes/{uuid}`: también lo abre quien tiene que resolver una autorización pendiente sobre esa orden (`ordenes.autorizar_prioridad`, `tramites.autorizar_excepcion`, `stock.aprobar_ajuste`), solo mientras espera; si no, 404.
- `GET identidad/autorizaciones/*`: sin cambios; `sujeto: { tipo: "orden_desarme", uuid }` es la referencia a la orden.
- `GET etiquetas-estado`: dos circuitos nuevos, «Motivos de rechazo de una orden» y «Corrección de stock por un rechazo», además de «pedido_movimiento.estado».

**Permiso nuevo:** `stock.equivalencias` (Supervisión y dirección; migración de datos `Identidad/Database/Migrations/2026_12_31_110000_…` para las bases con roles). **Parámetro nuevo:** `ordenes.aviso_stock.anios_de_diferencia` (entero, 0). **Avisos nuevos:** `pedido_movimiento`.

**Toque a Stock e Importación:** Importación, nada. Stock, aditivo: archivos nuevos (`Contracts/StockExistente`, `PiezaYaEnDeposito`, `DesarmeDeVehiculos`, `DesarmeDelVehiculo` y sus implementaciones; modelos, action, query, request y controller de equivalencias; migración `2026_12_31_640000_create_codigos_equivalencia_tables`), un caso en `StockPermiso`, un grupo de rutas al final de `routes.php` y dos `bind` en el provider. Casos: contrato nuevo de lectura `ModelosDeVehiculos` (+ un `bind`). Identidad: `Autorizaciones::pendientesSobre` y una fila en la matriz inicial.

**Cierre (31-dic):** suite completa `TEST_GRUPOS_PREFIJO=b TEST_GRUPOS=2 composer test:grupos` → 1411 tests, 10265 assertions, 0 fallas, 9 salteados (Imagick); Pint y Larastan nivel 8 en verde; `tests/Architecture` y `CoberturaDeAutorizacionTest` en verde.

**Sigue pendiente:** `esperado/ordenes.json`, escenarios y puerta de 12 usuarios; front `feat/e2-ordenes-ui`; E2-CAS-01 (pantalla de logística: ver DN-115).


---


# Línea G — Entrega 2: Stock del depósito

Ramas: backend `feat/e2-stock-deposito`, front `feat/e2-stock-deposito-ui` (desde `origin/main`). Tests puntuales con `phpunit.linea.xml` (base `avalautoparts_lineag_testing`); suite entera con `TEST_GRUPOS_PREFIJO=c TEST_GRUPOS=3 composer test:grupos`.

## Plan (orden del lead; cada bloque cierra con tests y suite)
- [x] B1 · E2-STK-01 depósito: recibir (sueltas y lote), pegar la oblea, ubicar; contrato `DesarmeDePiezas` para Órdenes — backend
- [x] B2 · E2-STK-07 políticas de oblea en el depósito — backend
- [x] B3 · E2-STK-02 alta de pieza con o sin documentación — backend
- [x] B4 · E2-STK-03 remito interno automático — backend
- [x] B5 · E2-STK-04 control de faltantes — backend
- [ ] B6 · E2-STK-05 compactación: **sin empezar**. E2-STK-06 vehículo partido: hecho (ver «Segunda tanda»)
- [ ] Front: pantallas Depósito (WIP en `63ea1b0`), alta de pieza, Movimiento entre sucursales, Control de faltantes; vitest + Playwright
- [ ] `esperado/stock.json` desde matriz e historias; escenarios, pantallas e historias de la puerta; puerta stock y predio con los 12
- [ ] Gate a main: Pint, Larastan, suite, tsc, eslint, prettier, vitest, Playwright; ff + push

## Línea G, estado al 31-dic (backend)

**Hecho y pusheado** (`feat/e2-stock-deposito`):
- `a7c7527` merge de `origin/main`. Suite sobre B1+B2 en esta máquina: 1149 tests, 7774 assertions, 0 fallas (main: 1133). **B1+B2 cerrados.**
- `719a45f` B3 alta de pieza + `FilasDelDeposito` y `LugarDePieza` extraídos de `DepositoQuery`.
- `0c0ae1e` B4 remito interno: tablas `remitos_internos`, `remitos_internos_lineas`, `faltantes`, `ajustes_stock`; `MaquinaPieza::Faltante`; `EstadoRemito` y `EstadoFaltante` en `estados()` del provider.
- `3377ced` B5 control de faltantes; `GET /stock/depositos` admite `stock.pegar_oblea` y `stock.resolver_faltante`.
- Cierre: suite completa sobre `3377ced` (`TEST_GRUPOS_PREFIJO=c TEST_GRUPOS=3 composer test:grupos`): **1191 tests, 8335 assertions, 0 fallas**, 9 salteados (los de Imagick, que esta máquina no tiene; ya se salteaban en main). Pint en verde. Larastan nivel 8: 0 errores. `tests/Architecture` y `CoberturaDeAutorizacionTest` van dentro de la suite. Tests nuevos: `AltaDePiezaTest`, `RemitosInternosTest`, `FaltantesTest`.
- Dudas resueltas: DN-90 a DN-95 (`docs/dudas.md`; las DN-75 a DN-82 del 30-dic siguen en la misma sección). README del módulo, glosario (`RemitoInternoLinea`), matriz de trazabilidad (R-6.4-06/09/11/12) y nota de `stock.consultar_todo` al día. Los `.draft` de `tasks/wip-linea-g/` ya no existen: todos quedaron en `app/`.

**Cambió para el front (respecto del WIP `63ea1b0`):** en las filas del depósito (`sueltas`, `lote`, `por-ubicar`) `donde` ahora es siempre texto: «Ruta · D-7» (antes «D-7»), el nombre de la ubicación si no tiene estantería, «En el vehículo» si sigue puesta (antes podía venir `null`).

**Eventos de Stock nuevos** (públicos, después del commit): `RemitoInternoGenerado(remitoId, remitoUuid, numero)` para el libro de actas (E3-LIB-02); `PiezaRecibidaEnDestino(piezaUuid, casoId, ubicacionId, remitoUuid)` para el aviso «llegó a tu sucursal» de Órdenes (E2-ORD-10); `FaltanteRegistrado(faltanteUuid, piezaUuid, casoId, origen)`. El mostrador se entera por `PiezaMovida`, que ya escucha `ActualizarMostrador`.

**Para la Línea F (Órdenes):**
- `Stock\Contracts\DesarmeDePiezas::desarmada()` no cambió.
- El ajuste por rechazo de orden: las tablas ya existen. `ajustes_stock` trae el CHECK `chk_ajustes_rechazo` (no se aplica sin `autorizacion_id`), `OrigenAjusteStock::RechazoOrden`, `OrigenFaltante::RechazoOrden` y `EstadoFaltante::EsperandoAprobacion`; el control de faltantes ya los lista y cuenta («Esperando aprobación») y `ResolverFaltanteAction` se niega a resolverlos (`faltante_espera_aprobacion`). Falta el contrato que los crea y el «Aprobar / Rechazar» (E2-ORD-04): **no crear otra tabla ni otra migración de `ajustes_stock`**.
- En `StockServiceProvider` solo se tocó `estados()` (dos enums más) y sus dos `use`.

**Sigue, en orden:**
1. Front contra los endpoints de abajo: entrada «Depósito» en `navigation.ts`, alta de pieza, Movimientos, Faltantes y «Registrar un faltante» en la ficha de la pieza; vitest, Playwright, lint, prettier, build.
2. `esperado/stock.json` desde la matriz y las historias; escenarios de la puerta. Puertas stock y predio hasta 0 FALLA y 0 sin probar; gate a main.
3. B6: E2-STK-05 compactación (depende de las órdenes abiertas de la Línea F y de las autorizaciones) y E2-STK-06 vehículo partido. Las dos son L y no entraron.
4. Pendiente chico: los endpoints nuevos no se probaron con `curl` contra un servidor (en esta máquina no hay base de desarrollo cargada); están cubiertos por los tests de Feature.

## Endpoints nuevos de la Entrega 2 (prefijo `/api/v1`, respuesta `{ data, message, errors }`)

Las reglas de negocio rechazan con 422 y `errors.regla`. Los `uuid` de alta los genera el cliente (UUIDv7): reenviar el mismo no duplica.

### Alta de pieza (B3) — permiso `stock.deposito`
| Método · ruta | Entra | Devuelve |
|---|---|---|
| `GET stock/deposito/alta/opciones?rp=` | `rp` entero | `{ caso_uuid, rp, vehiculo, piezas: [{ uuid, nombre, codigo, con_documentacion, en_stock }], estados: [{ valor, etiqueta }] }`. RP inexistente → 422 `errors.rp` |
| `POST stock/deposito/{deposito}/piezas` | `{ uuid, rp, pieza_catalogo (uuid), estado_conservacion (muy_bueno\|bueno\|regular\|malo), observacion?, estanteria? (uuid) }` | 201 `{ uuid, nombre, rp, con_documentacion, identificacion, situacion, donde }`. Reglas: `no_es_deposito`, `vehiculo_no_se_desarma`, `pieza_sin_rp`, `estanteria_de_otro_deposito`, `pieza_ya_en_stock`. Las fotos van después por `POST stock/piezas/{pieza}/fotos` (ya existía) |

### Remitos internos (B4)
| Método · ruta | Permiso | Entra | Devuelve |
|---|---|---|---|
| `GET stock/remitos?direccion=salen\|llegan&ubicacion={uuid}` | `stock.mover`, `stock.recibir_movimiento` o `stock.consultar_todo` | filtros opcionales; paginado | lista de **cabecera** `{ uuid, numero, etiqueta, estado, fecha, origen, destino, piezas, origen_uuid, destino_uuid, despachado_at, recibido_at }`. «llegan» no muestra los que no salieron |
| `GET stock/remitos/opciones` | ídem | — | `{ ubicaciones: [{ uuid, nombre }] }` |
| `GET stock/remitos/{remito}` | ídem | — | cabecera + `{ despacha, recibe, lineas: [{ pieza_uuid, nombre, rp, vehiculo, identificacion, con_documentacion, estado_conservacion, origen_texto, recibida (true\|false\|null), diferencia_motivo }] }` (sirve para imprimir) |
| `GET stock/remitos/piezas-para-mover?origen={uuid}&rp=` | `stock.mover` | `origen` obligatorio | hasta 100 filas como las del depósito, sin las que ya están en un remito abierto |
| `POST stock/remitos` | `stock.mover` | `{ uuid, origen, destino, piezas: [uuid] }` | 201 detalle, `estado: armado`, `numero: null`, `etiqueta: "En preparación"`. Reglas: `pieza_en_otro_remito`, `pieza_no_esta_en_el_origen`, `pieza_inexistente` |
| `PUT stock/remitos/{remito}/piezas` | `stock.mover` | `{ piezas: [uuid] }` (la lista entera) | detalle. `remito_ya_salio` si ya se despachó |
| `DELETE stock/remitos/{remito}` | `stock.mover` | — | `{ uuid }`. Solo en preparación (`remito_ya_salio`) |
| `POST stock/remitos/{remito}/despacho` | `stock.mover` | — | detalle con `numero`, `etiqueta: "RI-0001"`, `estado: despachado`. Repetirlo no hace nada. Reglas: `remito_vacio`, `pieza_no_esta_en_el_origen` |
| `POST stock/remitos/{remito}/recepcion` | `stock.recibir_movimiento` | `{ lineas: [{ pieza (uuid), llego (bool), motivo? (obligatorio si no llegó) }] }` con **todas** las piezas | detalle, `estado: recibido` o `con_diferencias`. Reglas: `faltan_piezas_por_confirmar`, `remito_no_esta_viajando`, `remito_ya_recibido` |

### Control de faltantes (B5)
| Método · ruta | Permiso | Entra | Devuelve |
|---|---|---|---|
| `GET stock/faltantes/resumen` | `stock.resolver_faltante` o `stock.consultar_todo` | — | `{ dias, registradas, esperando_aprobacion, resueltas, con_foto }` |
| `GET stock/faltantes?estado=abiertos\|resueltos` | ídem | paginado; por defecto los abiertos | `[{ uuid, cuando, pieza: { uuid, nombre, identificacion, rp, vehiculo, donde, situacion }, el_sistema_decia, motivo, foto_url, registrado_por, origen (registro\|remito\|rechazo_orden), estado (abierto\|esperando_aprobacion\|resuelto), resolucion, nota, resuelto_por, resuelto_at, autorizacion_uuid, puede_resolver_ajuste }]` (los dos últimos: ver «Cambió el 31-dic» en la Línea F) |
| `POST stock/faltantes` (multipart) | `stock.registrar_faltante` | `uuid`, `pieza` (uuid), `motivo` (máx. 200), `foto?` (jpeg/png/webp/heic, 15 MB) | 201 `{ uuid, estado, el_sistema_decia, con_foto }`. Si la pieza ya tiene una diferencia abierta devuelve esa. Regla: `pieza_fuera_del_stock` |
| `POST stock/faltantes/{faltante}/resolucion` | `stock.resolver_faltante` | `{ resolucion (ubicacion_corregida\|baja\|aparecio), estanteria? (uuid, obligatoria al corregir), nota? }` | `{ uuid, estado, resolucion }`. Reglas: `faltante_ya_resuelto`, `faltante_espera_aprobacion`, `falta_la_estanteria`, `oblea_perdida_no_va_a_estanteria` |

`GET stock/depositos` (ya existía) ahora admite además `stock.pegar_oblea` y `stock.resolver_faltante`. La foto del faltante se sirve por `foto_url` (`archivos.show`) a quien registra o resuelve faltantes y al de solo lectura.

## Segunda tanda — vehículo partido y planilla del buscador

Rama `feat/e2-partido-planilla` (sale de `feat/e2-ordenes` `6a50920`). Backend solamente.

- [x] E2-STK-06 · Vehículo partido: chasis y cabina (`b9169d7`)
- [x] E2-IMP-01 · Carga de la planilla del buscador (`127d8f4`), contra columnas supuestas (DN-104): el archivo de Aval no llegó
- [x] Cierre: suite completa sobre `127d8f4` (`TEST_GRUPOS_PREFIJO=c TEST_GRUPOS=2 composer test:grupos`): **1379 tests, 9942 assertions, 0 fallas**, 9 salteados (Imagick); incluye `tests/Architecture` y `CoberturaDeAutorizacionTest`. Pint en verde, Larastan 0 errores. Base: 1335 tests

**Datos:** tabla nueva `estructuras_vehiculo` (Stock); `ubicaciones_vehiculo.parte` (Predio); FKs `fk_piezas_estructura`, `fk_uv_estructura`, `fk_uv_estanteria`. Sin permisos nuevos. Después del deploy: `php artisan migrate` y `php artisan mostrador:reconstruir`.

### Endpoints nuevos (prefijo `/api/v1`)
| Método · ruta | Permiso | Entra | Devuelve |
|---|---|---|---|
| `GET stock/vehiculos/{caso}/piezas` | `stock.consultar`, `stock.deposito` o `stock.consultar_todo` | — | `{ vehiculo: { uuid, rp, dominio, marca, modelo, anio, tipo_vehiculo, ubicacion }, partido, lleva_cabina, estructuras: [{ uuid, tipo, estado, rp, caso_uuid, vehiculo, ubicacion, en_deposito, desde, piezas_puestas, partido_at }], grupos: { sueltas: [], chasis: [], cabina: [] \| null } }` (filas como las del depósito) |
| `GET stock/estructuras?ubicacion={uuid}` | `stock.deposito` o `stock.consultar_todo` | paginado | las partes guardadas, con la misma forma que `estructuras` |
| `POST stock/vehiculos/{caso}/particion` | `stock.deposito` | `{ piezas_de_cabina?: [uuid] }` | lo mismo que `GET …/piezas`. Repetirlo no duplica. Reglas: `vehiculo_no_se_desarma`, `vehiculo_sin_recibir`, `cabina_no_aplica`, `pieza_no_esta_puesta` |
| `POST stock/estructuras/{estructura}/ubicacion` | `stock.deposito` | `{ sector (uuid) }` o `{ estanteria (uuid) }`, `uuid?` | la parte con su lugar. Reglas: `estructura_ya_no_esta`, `estanteria_fuera_de_uso`, `no_es_lugar_para_estructuras`, y las del tope del sector |
| `PUT stock/piezas/{pieza}/grupo` | `stock.deposito` | `{ grupo: chasis \| cabina }` | la pieza con su grupo. Reglas: `pieza_no_esta_puesta`, `cabina_no_aplica`, `vehiculo_sin_partir`, `estructura_ya_no_esta` |

### Endpoints que cambiaron
| Método · ruta | Qué cambió |
|---|---|
| `GET stock/mostrador` y ficha de la pieza | suman `grupo` (`suelta` / `chasis` / `cabina`); la pieza de una parte sale con `donde: "estructura"` (tratarla como puesta) |
| `GET predio/sectores/{sector}/vehiculos` | una entrada por parte del vehículo partido, con `parte` (`chasis` / `cabina` / `null`) |
| `POST predio/…` ubicar o cambiar de lugar un vehículo | rechaza con `vehiculo_partido` si el vehículo ya está partido |
| `GET importacion/tipos` · `POST importacion/corridas` | aceptan `tipo: planilla_buscador` (`importacion.ejecutar`), sin lugar ni filtro por fecha. Columnas: **rp**, **pieza**, esta, cantidad, conservacion, observacion, dominio |

### Queda abierto
- **Archivo real del buscador**: ajustar encabezados y lectura (lista en `app/Modules/Importacion/README.md`).
- **Órdenes** (otra línea): con chasis y cabina en predios distintos, la orden debería ir a donde está la parte de la pieza; hoy recibe el lugar de la cabina (DN-109). **Resuelto en el tercer lote (DN-120).**
- **Compactación** (E2-STK-05) no entra en esta tanda: el `estado` de cada parte ya la contempla. **Hecha en el tercer lote (ver «Entrega 2 — estado de la integración»).**
- Front: pantallas del vehículo partido y entrada de la planilla en la herramienta de importación.

## Entrega 2 — estado de la integración

Rama `feat/e2-integracion` (merge de las líneas F y G, `078b6a8`) + el tercer lote de backend (31-dic). Suite completa sobre el merge, antes de tocar nada: **1455 tests, 10605 assertions, 0 fallas, 9 salteados** (Imagick): el merge no rompió nada. Suite al cierre del lote: **1528 tests, 11174 assertions, 0 fallas, 9 salteados** (`TEST_GRUPOS_PREFIJO=b TEST_GRUPOS=2 composer test:grupos`); Pint y Larastan sin errores.

### Historias de la Entrega 2 cerradas en backend (23 de 23)

- [x] E2-ORD-01 a E2-ORD-13 (Órdenes completo: consulta, orden, trabajo del día, rechazo, cliente esperando, aviso de stock, pedido a las grúas, tablero, condición de entrega, llegó a tu sucursal, trámite sin finalizar, más desarmados, confirmar pieza sugerida).
- [x] E2-STK-01 a E2-STK-04 y E2-STK-07 (depósito, alta de pieza, remito interno, faltantes, políticas de oblea).
- [x] E2-STK-05 Compactación (este lote).
- [x] E2-STK-06 Vehículo partido, con sus dos pendientes (este lote): la orden y el pedido a las grúas van a la parte que tiene la pieza; cambiar el tipo de un partido se rechaza con `vehiculo_partido`.
- [x] E2-CAS-01 Pantalla de logística completa (este lote; el front la compone, ver abajo).
- [x] E2-IMP-01 Planilla del buscador (contra un formato supuesto: falta el archivo de Aval).
- [x] E2-IDE-01 Autorizaciones de la E2 por el mecanismo común: prioridad sobre el límite, ajuste por rechazo, desarme con trámite sin finalizar y, desde este lote, `compactar_con_pendientes`.

Trazabilidad historia → test: `docs/qa/matriz-trazabilidad.md` §9. Dudas del lote: `docs/dudas.md` DN-120 a DN-133 y DH-60 a DH-63 (ninguna abierta).

### Endpoints nuevos de este lote (prefijo `/api/v1`, respuesta `{ data, message, errors }`; regla de negocio = 422 con `errors.regla`)

| Método · ruta | Permiso (uno alcanza) | Payload → respuesta |
|---|---|---|
| `GET stock/compactaciones/candidatos` | `stock.compactar`, `stock.autorizar_compactacion` | `?page&per_page` → paginado de filas: `caso_uuid`, `rp`, `dominio`, `vehiculo`, `parte` (`null`/`chasis`/`cabina`), `estructura_uuid`, `donde_esta`, `piezas {cargadas, pedidas, vendidas, en_deposito, en_el_vehiculo, faltantes}`, `controles {dado_de_baja, tramite_finalizado, piezas_comprometidas, ordenes_abiertas, pendientes[], pide_autorizacion, pide_confirmacion_y_motivo}`, `compactacion` (o `null`) |
| `GET stock/compactaciones/vehiculos/{caso}` | ídem | → `dado_de_baja`, `partido`, `a_compactar[]` (la fila de arriba + `sigue_puesto[]`: cada pieza con `estado_comercial` y `con_orden_abierta`), `faltantes[]`, `en_deposito[]` |
| `POST stock/compactaciones/vehiculos/{caso}` | `stock.compactar` | `{ desde?: lista|patio|logistica, estructura?: uuid, confirmada?: bool, motivo?: string }` → `compactacion {uuid, estado, via, motivo, autorizacion_uuid, motivo_no_autorizada, marcada_at, retirado_at, ocupa_su_lugar}`. `estado` = `marcada` o `esperando_autorizacion`. Reglas: `vehiculo_sin_baja`, `falta_confirmar`, `falta_el_motivo`, `vehiculo_partido` (falta `estructura`), `estructura_de_otro_vehiculo`, `estructura_ya_no_esta`, `caso_complicado`, `caso_anulado`, `no_se_compacta`, `vehiculo_sin_recibir`. Repetirlo devuelve la misma marca |
| `GET stock/compactaciones` | `stock.compactar`, `stock.autorizar_compactacion`, `predio.cambiar_ubicacion` | `?estado=marcada|esperando_autorizacion|retirada|no_autorizada` (por omisión `marcada`) → paginado, misma fila |
| `POST stock/compactaciones/{uuid}/retiro` | `predio.cambiar_ubicacion`, `stock.compactar` | sin cuerpo → `compactacion` + `lugar_liberado`. Regla: `vehiculo_sin_marcar`. Repetirlo no cambia nada |
| `GET ordenes/logistica/vehiculos` | `casos.logistica`, `casos.mandar_desarmar`, `ordenes.ver_todas` | `?casos[]=uuid` (1 a 50) → por vehículo: `caso_uuid`, `rp`, `partido`, `desarme {cargadas, le_quedan, ya_salieron, porcentaje}` (o `null`), `ordenes_abiertas`, `unidades[]` (`parte`, `estructura_uuid`, `donde_esta`, `se_desarma_el_interior_ahi`, `pedidos_a_las_gruas[] {uuid, estado, estado_etiqueta, area, area_etiqueta, responsable, pedido_at, tomado_at}`, `envio_a_desarme {uuid, estado, estado_etiqueta, mandado_por, mandado_at, nota}`, `compactacion`, `se_puede_mandar_a_desarmar`) |
| `POST ordenes/logistica/vehiculos/{caso}/desarme-interior` | `casos.mandar_desarmar` | `{ estructura?: uuid, nota?: string }` → la fila del vehículo. Reglas: `vehiculo_partido`, `estructura_de_otro_vehiculo`, `estructura_ya_no_esta`, `vehiculo_para_compactar`, `caso_complicado`, `caso_anulado`, `no_se_desarma`, `vehiculo_sin_ubicacion`. Repetirlo no cambia nada |

Las autorizaciones de compactación se resuelven en las rutas de siempre (`POST identidad/autorizaciones/{uuid}/aprobar|rechazar`); el pedido trae `datos {compactacion_uuid, caso_uuid, rp, parte, pendientes[], piezas_comprometidas[]}`.

### Endpoints que cambiaron en este lote

| Método · ruta | Qué cambió |
|---|---|
| `GET ordenes/movimientos` | cada pedido suma `parte` y `mandado_a_desarmar` (los permisos no cambian) |
| `GET ordenes/mas-desarmados` | el vehículo marcado para compactar ya no figura (los permisos no cambian) |
| `GET ordenes`, `GET ordenes/{orden}`, tablero y trabajo del día | la orden suma `parte`; `vehiculo.donde_esta` es el lugar de esa parte |
| `GET ordenes/pedido/opciones` | cada pieza suma `parte` y `donde_esta`; `se_desarma_ahi` y `motivo` salen del lugar de su parte; motivo nuevo «ya está marcado listo para compactar» |
| `POST ordenes` | regla nueva `vehiculo_para_compactar` |
| `PUT casos/{caso}` | regla nueva `vehiculo_partido` al cambiar el tipo de un vehículo ya partido |
| `POST casos/{caso}/documentos` | con `tipo: constancia_compactacion` el caso pasa al histórico si no le queda nada abierto |

### La pantalla de logística (E2-CAS-01): qué llamadas compone el front

Casos no puede leer piezas ni órdenes (DN-110, DN-115, DN-132), así que no hay un endpoint único:

1. `GET casos/logistica/vehiculos` y `GET casos/logistica/lugares-libres` (E1): los vehículos y los lugares libres.
2. `GET ordenes/logistica/vehiculos?casos[]=…` con los `uuid` de la página: cuánto le queda a cada uno, pedidos a las grúas, envío al interior y compactación.
3. `GET ordenes/mas-desarmados`. La cola completa de pedidos a las grúas (`GET ordenes/movimientos`) sigue siendo de quien mueve los vehículos o ve todas las órdenes; a la pantalla de logística los pedidos le llegan por vehículo en el paso 2.
4. Decidir: `POST ordenes/logistica/vehiculos/{caso}/desarme-interior` o `POST stock/compactaciones/vehiculos/{caso}` con `desde: "logistica"`, `confirmada: true` y `motivo`.

### Pasos de deploy de la Entrega 2

1. `php artisan migrate --force`. Migraciones de este lote: `2026_12_31_800000` (Órdenes: `estructura_id` en `ordenes_desarme` y `pedidos_movimiento`, clave del pedido abierto por parte), `2026_12_31_810000` (Stock: `compactaciones`), `2026_12_31_820000` (Órdenes: `envios_a_desarme`). Todas reversibles.
2. Migraciones de datos de permisos (corren con el `migrate`; idempotentes; en una base sin roles no hacen nada): `2026_12_31_100000` (rechazar órdenes), `2026_12_31_110000` (`stock.equivalencias`), `2026_12_31_120000` (`casos.mandar_desarmar` a quien tiene `stock.compactar`). El catálogo de permisos se sincroniza en el deploy como siempre.
3. `php artisan mostrador:reconstruir` después de migrar (y después de cada importación): la proyección suma `grupo` del vehículo partido y deja de mostrar lo compactado.
4. Reiniciar los workers (`queue:restart`): hay listeners nuevos (aviso de vehículo para compactar, cierre de órdenes del compactado, envío al interior).
5. Sin parámetros nuevos ni variables de entorno nuevas en este lote. Casillero que cambió de arranque: `casos.mandar_desarmar` (ahora en Supervisión y dirección).

### Qué espera archivos o definiciones de Aval

- **Planilla del buscador** (E2-IMP-01): construida contra un formato supuesto (DN-104); con el archivo real se ajustan encabezados y lectura.
- **Tabla de equivalencias**: arranca vacía; la carga el cliente (`stock.equivalencias`).
- **§8 con valores de arranque** que el cliente puede cambiar sin código: a quién le llega el aviso de «listo para compactar» (DH-61), quién marca y quién manda a desarmar (permisos), las palabras de los estados nuevos (compactación, envío a desarme).
- **Venta de chatarra** (E3-FAC-17): no construida; cuelga de `compactaciones`.

### Queda para el front y la puerta

- Pantallas: Compactación (candidatos, detalle, marcar, lo marcado y retiro), la opción «compactar» en el patio (`desde: patio`), la pantalla de logística completa y la parte (`chasis`/`cabina`) en órdenes y pedidos a las grúas.
- Los endpoints de este lote están cubiertos por tests de Feature; no se probaron con `curl` contra un servidor.
