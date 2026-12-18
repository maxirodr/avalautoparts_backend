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
- [ ] `docs/deploy.md` — staging: **bloqueado por servidor** (decide Juani)
- [x] `docs/dudas.md` consolidado
- [x] Revisión cruzada (consistencia entre docs)
- [ ] Presentación a Juani y aprobación de arquitectura + modelo de datos (gate antes de código de negocio)

## Revisión
- **Código:** backend Laravel 13 (lint, Larastan 8, 175 tests / 2782 assertions verdes; /api/health y /api/errors probados con curl) y frontend React 19 + Vite 8 (typecheck, lint, 17 Vitest, 4 e2e, build) en main.
- **Facturación:** por la API pública de Cuonti (ADR-005). Dos brechas derivadas por Juani a la sesión de Cuonti: punto de venta por sucursal (bloquea E3) y NC por renglón.
- **Dudas:** 58 levantadas, **0 abiertas**, todas resueltas contra el material de Aval con cita (`docs/dudas.md`). Las resoluciones ya están aplicadas a historias (179), backlog, modelo, arquitectura, ADR-004/006/007/008/009 y QA.
- **Cambios de fondo por las resoluciones:** invariante 7 avisa y pide confirmación registrada (no bloquea, §6.7); oblea única por su número **sin ceros a la izquierda**; venta del vehículo entero = Administración; importación por planilla y por entrega; franja horaria = unión.
- **Riesgo de plazo:** la E1 estimada (~90 días-línea) no entra en 3 semanas; recortes R0–R6 en el backlog, R2 y R6 solo con acuerdo escrito de Aval.
- **Staging = servidor 9** (Juani, 18-dic). **Pendiente:** servidor de producción; OK de recursos de QA (4 runners) y Workflow; poppler-utils + Imagick en servidores; aprobación del Sprint 0.
