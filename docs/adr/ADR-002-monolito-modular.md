# ADR-002 — Monolito modular

- **Estado:** propuesto (Sprint 0, 18-dic-2026) — pendiente de aprobación de Juani.
- **Rol que lo firma:** CTO / Arquitecto.
- **Fuentes:** prompt de desarrollo §3 ("Backend: monolito modular con arquitectura limpia"); documento del sistema v2.1, Anexo A; `docs/arquitectura.md` §1–§3.

## Contexto

El sistema cubre un recorrido largo y muy encadenado (compra → caso → trámite → predio → stock → orden → venta → factura → libro), con **una sola carga por operación** (§12.6) y operaciones que tienen que ser atómicas (la venta, su cobro y su comprobante; la seña y la reserva de la pieza). Son 41 usuarios, ~3.500 vehículos vivos y ~175.000 piezas. Lo construye un equipo chico —humano y agentes de IA— en tres entregas de 3, 6 y 9 semanas, y lo mantiene NexoSmart.

El riesgo real no es la escala: es el **acoplamiento**. Si Ventas lee la tabla de piezas y Facturación actualiza el estado de una reserva, en la Entrega 3 nadie sabe qué rompe qué, y un agente que entra sin contexto no puede razonar sobre un módulo sin leer los otros trece.

## Decisión

**Un monolito Laravel dividido en 14 módulos** (Casos, Tramites, Predio, Stock, Ordenes, Ventas, Facturacion, Posventa, Libros, Panel, Casos08, Identidad, Avisos, Importacion), más un **shared kernel** mínimo. Una base MySQL, un deploy.

### 1. Qué es un módulo

- Una carpeta `app/Modules/<Modulo>/` con sus capas (ADR-003), sus migraciones, seeders, factories, rutas (`/api/v1/<modulo>/...`), listeners, tareas del scheduler y un `README.md` con sus reglas y las secciones del documento que cubre.
- Un `<Modulo>ServiceProvider` que registra todo eso y declara **las tablas que posee** (`public const TABLAS = [...]`). Cada tabla tiene exactamente un dueño.
- Tests en `tests/Modules/<Modulo>/{Unit,Feature}`.

### 2. Qué es público

Solo dos carpetas son visibles desde afuera:

- **`Contracts/`** — interfaces chicas, una por capacidad (`CasoLookup`, `HabilitacionPiezas`, `PrecioSugerido`), con DTOs de lectura `readonly`. Las implementa el propio módulo en `Infrastructure/` y las enlaza su ServiceProvider. **Nunca devuelven modelos Eloquent**: devuelven DTOs, para que nadie pueda hacer `->save()` sobre algo ajeno.
- **`Events/`** — los eventos de dominio que publica (lista y modos en `docs/arquitectura.md` §3).

Todo lo demás (`Domain`, `Application`, `Infrastructure`, `Http`) es **privado** del módulo.

### 3. Cómo se comunican

| Necesidad | Mecanismo | Ejemplo |
|---|---|---|
| Preguntarle algo a otro módulo | interfaz de `Contracts` (consulta) | Ordenes pregunta `CuentaCorrienteConsulta::tieneCuenta()` antes de publicar `OrdenSinSenia` |
| Pedirle a otro módulo que haga algo, como parte de mi transacción | interfaz de `Contracts` (comando) | la caja (Facturacion) cobra la seña y llama `Senias::marcarTomada()` de Ventas |
| Que otros reaccionen a algo que pasó | **evento** | `PiezaMovida` → remito interno; `SeniaTomada` → reserva + orden marcada |

- **El grafo de dependencias por interfaz es acíclico** (diagrama en `docs/arquitectura.md` §1). Si un módulo de "más abajo" necesita enterarse de algo de "más arriba", escucha un evento; no lo llama.
- **Eventos sync vs async**: los sync corren en la misma transacción y solo existen para sostener un invariante; los async se encolan después del commit y son idempotentes. El modo es parte del contrato del evento.
- **Nunca tablas ajenas**: ni `DB::table('ajena')`, ni `join` contra una tabla de otro módulo, ni relaciones Eloquent hacia un modelo de otro módulo. Se referencia por **ID** (columna `caso_id`), y los datos se piden por la interfaz.
- **Claves foráneas entre módulos sí** (integridad referencial, con `RESTRICT`): la base protege los datos aunque el código no cruce el límite. Es la diferencia entre *integridad* (base) y *acoplamiento* (código).
- **Lecturas de reporte** (Libros, Panel, mostrador): no hacen `join` de tablas ajenas; usan **interfaces de consulta** que el dueño expone (`ComprobantesParaLibro`) o **proyecciones** propias alimentadas por eventos (ADR-008). Si una interfaz de consulta resulta lenta, se optimiza **dentro** del dueño, que es quien conoce sus índices.

### 4. Shared kernel (`app/Shared`)

Solo lo que de verdad usan todos y cambia poco: `Rp`, `NumeroOblea` (con sus formatos, ADR-009), `Importe`, `EventoDominio`, `Actor`, `Parametros` + enum `Parametro`, `Archivos` (ADR-007), middleware de idempotencia, `ApiResponse` y el `Handler` de errores. **Cambiar el shared kernel requiere un ADR**; si algo es de un solo módulo, va en ese módulo.

### 5. Cómo se verifica (tests de arquitectura)

Corren en CI en cada PR, junto con la suite. Si fallan, no hay merge.

1. **Límites de namespace** (Pest `arch()`), generado para cada par de módulos:
   ```php
   arch("Stock no usa internos de Ventas")
       ->expect('App\Modules\Stock')
       ->not->toUse([
           'App\Modules\Ventas\Domain',
           'App\Modules\Ventas\Application',
           'App\Modules\Ventas\Infrastructure',
           'App\Modules\Ventas\Http',
       ]);
   ```
2. **Capas** (ADR-003): `Domain` no usa `Http`, `Application`, `Infrastructure`, `Illuminate\Support\Facades`, `Illuminate\Http`; `Application` no usa `Http`; los `Contracts` no exponen tipos de `Illuminate\Database\Eloquent`.
3. **Grafo acíclico**: un test lee las dependencias declaradas por `Contracts` usados en cada módulo y falla si aparece un ciclo o una flecha no listada en `docs/arquitectura.md` §1 (la lista vive en `tests/Architecture/dependencias.php`; agregar una flecha es un cambio revisado por el CTO).
4. **Tablas ajenas**: un test recorre el código de cada módulo buscando `DB::table(`, `->from(`, `->join(` y SQL crudo, extrae el nombre de tabla y falla si no está en `TABLAS` del propio módulo. Y otro verifica que cada migración crea solo tablas declaradas por su módulo y que **ninguna tabla tiene dos dueños**.
5. **Sin modelos ajenos**: ningún `belongsTo`/`hasMany` apunta a un modelo de otro namespace de módulo (lo cubre el punto 1).

## Alternativas descartadas

- **Microservicios.** Transacciones distribuidas para algo que hoy es un `DB::transaction`; despliegue, observabilidad y consistencia eventual en todo; un equipo chico y 41 usuarios. Costo sin beneficio.
- **Monolito Laravel "clásico"** (`app/Models`, `app/Http/Controllers` planos). Es lo más rápido en la semana 1 y lo más caro en la 9: nada impide que Ventas toque `piezas`, y un agente de IA no tiene un borde que lo contenga.
- **Paquetes Composer por módulo** (`packages/aval/stock`). Aislamiento más fuerte, pero versionado, autoload y migraciones repartidas sin ganancia real en un solo repo con un solo deploy. Si algún día un módulo se extrae, la frontera `Contracts`/`Events` ya está.
- **`nwidart/laravel-modules`.** Aporta generadores y convenciones propias que no necesitamos y una dependencia más que mantener; la estructura de carpetas + ServiceProvider + tests de arquitectura logra lo mismo con código nuestro.
- **Deptrac** para los límites. Válido, pero suma otra herramienta y otro lenguaje de configuración; `arch()` de Pest corre con la suite y lo lee cualquiera.
- **Prohibir FKs entre módulos.** Ganaría independencia de esquema que no vamos a usar, y perdería la integridad referencial que el DBA necesita.

## Consecuencias

- Cada módulo se puede leer, testear y entregar a staging por separado — que es exactamente cómo pide entregar el §7 del prompt (la puerta por módulo).
- Hay más archivos que en un Laravel plano (interfaces, DTOs, providers). Es el precio de que un agente pueda trabajar en Stock leyendo solo Stock y los `Contracts` que usa.
- Algunas consultas que serían un `join` pasan a ser dos lecturas (una por interfaz). Con el volumen del sistema no se nota; donde importa (mostrador) hay proyección (ADR-008).
- El grafo de dependencias es un documento vivo: agregar una flecha es una decisión del CTO, no un `use` más.
