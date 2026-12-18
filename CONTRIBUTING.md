# Cómo contribuir

Una rama por historia o por módulo (`feat/stock-mover-pieza`), PR a `main`, CI verde y revisión del Tech Lead. Commits conventional **en inglés**. Antes de abrir el PR:

```bash
composer lint && composer analyse && composer test
```

## Checklist de PR del Tech Lead

El PR no se aprueba si algún punto no se cumple. Si un punto no aplica, se dice por qué en la descripción.

### Diseño
- [ ] **SOLID**: una responsabilidad por clase; se extiende por estrategia o evento, no agregando `if` a un método que crece; interfaces chicas (un puerto por capacidad); dependencias inyectadas.
- [ ] **Capas respetadas** (ADR-003): controller delgado → Action (`execute(DTO, Actor)`) → Domain. Nada de lógica en controllers, modelos gordos ni observers de Eloquent.
- [ ] **Límites de módulo** (ADR-002): de otro módulo solo `Contracts` y `Events`; ninguna tabla ajena (ni `join`, ni `DB::table`, ni relación Eloquent hacia otro módulo).
- [ ] Archivos de **~200 líneas como máximo** (Actions ~150). Si crece, se parte.
- [ ] **Sin números mágicos**: todo lo de negocio (montos, plazos, topes, días) es configuración / parámetro, no una constante en el código.
- [ ] Nombres según **ADR-001** (sustantivo del cliente en español, lo técnico en inglés). Sustantivo nuevo → agregado al glosario en este PR.

### Errores y datos
- [ ] **Sin `catch` genérico** que se trague el mensaje: se captura el tipo concreto y se relanza con contexto, o se deja subir al handler.
- [ ] Validación en los bordes (FormRequest para la forma, la Action para la regla). El front no duplica reglas de negocio.
- [ ] **Idempotencia**: lo que crea algo que no puede duplicarse (oblea asignada, seña, cobro, comprobante, aviso) resiste el doble clic y el reintento (`Idempotency-Key` + idempotencia natural del dominio).
- [ ] Transacción explícita y `lockForUpdate()` donde hay invariantes (RP, oblea, sector, reserva).
- [ ] 🔴 **Ningún dato real** (CUIT, DNI, patentes, motor/chasis, obleas) en código, seeders, fixtures, tests ni logs.

### Seguridad
- [ ] **Autorización en cada endpoint**: permiso de la matriz en el FormRequest **y** Policy del objeto (alcance / IDOR) en la Action.
- [ ] Archivos privados solo por endpoint autorizado.
- [ ] Respuestas con `ApiResponse` (`{ data, message, errors }`), listados paginados.

### Tests
- [ ] Tests con **nombres que dicen la regla** (`it('no compacta un vehículo con una pieza señada sin autorización')`).
- [ ] **Permisos permitidos y denegados por endpoint** (al menos: con permiso → OK; sin permiso → 403; fuera de alcance → 404).
- [ ] Casos borde del material real (con datos ficticios), no solo el camino feliz.
- [ ] La suite corre contra `avalautoparts_testing` y el conteo de assertions sube (una suite con 0 assertions no prueba nada).
- [ ] Endpoint nuevo probado también con `curl` (código y payload) — pegado en el PR.

### Calidad y trazabilidad
- [ ] `composer lint`, `composer analyse` (Larastan nivel 8) y `composer test` limpios, sin `@phpstan-ignore` ni baseline nuevos.
- [ ] **Matriz de trazabilidad actualizada** (`docs/qa/matriz-trazabilidad.md`): sección del documento → regla → test.
- [ ] `README.md` del módulo actualizado si cambió una regla del módulo.
- [ ] Migraciones reversibles, en `Database/Migrations` del módulo dueño de la tabla.
