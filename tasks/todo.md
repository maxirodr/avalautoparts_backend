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
