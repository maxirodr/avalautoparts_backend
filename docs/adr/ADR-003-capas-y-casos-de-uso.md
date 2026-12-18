# ADR-003 — Capas y casos de uso

- **Estado:** propuesto (Sprint 0, 18-dic-2026) — pendiente de aprobación de Juani.
- **Rol que lo firma:** CTO / Arquitecto.
- **Fuentes:** prompt de desarrollo §3 (capas Http / Application / Domain / Infrastructure, "código apto IA", "Repository solo si hace falta"); `docs/arquitectura.md` §4 y §6; ADR-002.

## Contexto

El prompt fija cuatro capas con dependencias solo hacia adentro y pide que el código lo pueda leer, extender y testear un agente sin contexto previo: una responsabilidad por clase, archivos de ~200 líneas, el dominio sin framework, idempotencia en el backend antes que guards de UI. Laravel empuja en la dirección contraria (modelos Active Record, facades, lógica en controllers). Hay que decidir **dónde corta cada capa** de forma que sea verificable y no burocrática.

## Decisión

### 1. Las capas y qué puede usar cada una

| Capa | Contiene | Puede usar | No puede usar |
|---|---|---|---|
| **Http** | Controllers (una acción o un recurso REST, sin lógica), FormRequests, API Resources, `routes.php` | Application, Domain (tipos), Contracts de otros módulos **no** | lógica de negocio, queries |
| **Application** | **Actions** (un caso de uso por clase), DTOs de entrada y salida, **Queries** (query objects de listados), listeners que orquestan | Domain, Contracts de otros módulos, `DB::transaction`, `Gate`, el despachador de eventos | Http, Request, Response |
| **Domain** | Models (entidades Eloquent), Enums, Value Objects, States, Strategies, Rules (reglas puras), eventos internos, excepciones de dominio, **puertos** (interfaces que implementa Infrastructure) | PHP puro; los Models extienden `Eloquent\Model` (excepción explícita, punto 2) | facades, `Http`, `Application`, `Infrastructure`, `config()`, `now()` sin `Clock` |
| **Infrastructure** | implementaciones de puertos y de `Contracts`, adapters externos (API de Cuonti, poppler, storage, Excel), Repositories cuando hacen falta, casts, listeners técnicos | todo lo de adentro + framework + librerías | Http |

Lo verifica `tests/Architecture` (ADR-002 §5).

### 2. Los modelos Eloquent viven en Domain — con reglas

Separar entidad de dominio y modelo de persistencia duplica cada clase y no gana nada con este volumen. Decisión pragmática:

- Los **modelos Eloquent son las entidades** y viven en `Domain/Models`.
- **No tienen lógica de negocio que crezca**: delegan en objetos de dominio puros. `$orden->estado()` devuelve un `OrdenDesarmeEstado` (State) que sabe sus transiciones; `CompactacionPermitida::evaluar(...)` es una clase pura con unit tests sin base.
- Los atributos de dominio se castean a **value objects** (`Rp`, `NumeroOblea`, `Importe`, `Ubicacion`, `RangoAnios`) con casts de `Infrastructure`.
- **Nada de `$fillable` masivo desde el request**: los modelos se llenan desde DTOs dentro de las Actions.
- Sin lógica en observers de Eloquent (`saving`, `created`): lo que pasa al guardar es una regla y va en la Action o en un listener de un evento de dominio, donde se ve.

### 3. Una Action por caso de uso

```php
declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

final class MovePiezaAction
{
    public function __construct(
        private readonly TopeEstanteria $topeEstanteria,   // regla de dominio
        private readonly Dispatcher $eventos,
    ) {}

    public function execute(MovePiezaData $data, Actor $actor): PiezaMovidaResult
    {
        $pieza = Pieza::findByUuidOrFail($data->piezaUuid);
        Gate::forUser($actor->user)->authorize('mover', $pieza);   // permiso + alcance (ADR-004)

        return DB::transaction(function () use ($pieza, $data, $actor) {
            $pieza = $pieza->lockForUpdate()->refresh();
            $this->topeEstanteria->verificar($data->destino);
            $pieza->moverA($data->destino, $actor);                   // State valida la transición
            $this->eventos->dispatch(new PiezaMovida(...));          // sync: genera el remito interno
            return PiezaMovidaResult::from($pieza);
        });
    }
}
```

Reglas:

- **Nombre = verbo técnico en inglés + sustantivo del cliente** (ADR-001): `RegisterCasoAction`, `AssignObleaToPiezaAction`, `TakeSeniaAction`, `CloseVentaAction`.
- **Un único método público `execute(DTO, Actor)`**. El `Actor` (usuario, IP, dispositivo) viaja explícito: el dominio no lee `auth()`.
- La Action **autoriza el objeto** (Policy) aunque el FormRequest ya haya chequeado el permiso: el FormRequest dice "puede mover piezas", la Policy dice "puede mover **esta** pieza" (IDOR, ADR-004).
- **Transacción explícita en la Action**, con `lockForUpdate()` sobre lo que tiene que quedar consistente (secuencia del RP, sector, oblea, reserva). Las Actions no se anidan transaccionalmente por accidente: si una Action necesita a otra del **mismo** módulo, la inyecta y la llama dentro de su transacción (Laravel usa savepoints); si es de **otro** módulo, usa su `Contracts`.
- **Eventos**: los sync se despachan dentro de la transacción; los async implementan `ShouldDispatchAfterCommit` y se encolan solo si la transacción confirmó (`docs/arquitectura.md` §3).
- Excepciones de dominio con **código estable**: `ReglaDeNegocioException('sector_lleno')`, `RequiereAutorizacion('compactar_con_senia')`. El Handler las traduce a la respuesta estándar. **Nunca un `catch` genérico** que se trague el mensaje: se capturan tipos concretos y se relanzan con contexto.
- Una Action que pasa de ~150 líneas se parte: lo que crece es una Strategy, una regla de dominio o un listener.

### 4. DTOs

- `final readonly class` con tipos estrictos y constructor nombrado. Sin arrays asociativos entre capas.
- **Entrada**: se construyen en el FormRequest (`$request->toData(): MovePiezaData`), ya validados en forma. El FormRequest valida **forma** (tipos, largos, existencia); la Action valida **reglas** (tope, estado, habilitación). El frontend replica solo la forma (zod), nunca la regla.
- **Salida**: la Action devuelve un DTO de resultado o el modelo; el **API Resource** decide qué sale (y oculta campos según permiso, como los precios).
- DTOs de `Contracts` (lectura entre módulos): `readonly`, sin modelos adentro.

### 5. Idempotencia

- **Header `Idempotency-Key`** (UUID generado por el cliente) obligatorio en los endpoints que crean algo que no puede duplicarse: recepción, alta de pieza, asignación de oblea, seña, cobro, cierre de venta, emisión de comprobante, movimiento de pieza, faltante. Middleware del Shared: guarda `(user_id, key) → hash del request, status, body` por 30 días; un reenvío idéntico devuelve la respuesta original; mismo key con otro cuerpo → 422.
- **Además, idempotencia natural en el dominio**: recursos creados desde el celular llevan su **UUID generado en el cliente** (`UNIQUE`), la asignación de oblea es un `UPDATE … WHERE pieza_id IS NULL`, el comprobante lleva su **clave de operación** (ADR-005). El header protege la red; el dominio protege el dato.

### 6. Queries (query objects) para listados

- `Application/Queries/<Listado>Query` recibe un DTO de filtros y arma el builder con **filtros componibles** (`FiltroPorRp`, `FiltroPorOblea`, `FiltroPorMarcaModeloAnio`, `FiltroPorUbicacion`), cada uno una clase chica con `aplicar(Builder): Builder`. Agregar un filtro es agregar una clase, no un `if`.
- Paginación por defecto (25). Ordenamientos en lista blanca. Eager loading explícito; `Model::preventLazyLoading()` activo fuera de producción.
- Exportar a Excel (§6.10) reutiliza la misma Query, por streaming.

### 7. Cuándo sí Repository

Por defecto **no**: las Actions usan Eloquent directamente y las Queries son query objects. Se usa Repository (interfaz en Domain, implementación en Infrastructure) **solo** cuando:

1. **La consulta es compleja y reutilizada** y conviene un nombre de dominio que la esconda: `PiezaProyeccionRepository` (upsert y lectura del read model del mostrador, ADR-008).
2. **La importación**: staging de filas, búsqueda por identificadores históricos, aplicación por lotes (`StagingImportacionRepository`).
3. **El dato vive afuera**: no es un Repository sino un **Adapter** detrás de un puerto (`EmisorComprobantes`, `AlmacenArchivos`, `LectorPdf`).

Nunca un `BaseRepository` genérico ni un Repository que envuelva `find()`/`save()` sin agregar nada.

### 8. Tiempo y aleatoriedad inyectables

`Clock` (interfaz en el Shared, implementación con `CarbonImmutable` y `America/Argentina/Buenos_Aires` para reglas de calendario) y `GeneradorUuid`. El dominio los recibe; los tests los fijan. Así "la reserva vence a los 15 días" se testea sin `sleep` ni `travel` global.

## Alternativas descartadas

- **Lógica en controllers / modelos gordos.** Es el Laravel por defecto y lo que el prompt prohíbe: imposible de testear sin HTTP y crece sin borde.
- **Entidades de dominio puras + mapeo a Eloquent** (estilo Doctrine). Duplica cada clase para 14 módulos; el beneficio (dominio 100 % libre de framework) no compensa con este volumen. Lo que sí se exige puro son las **reglas** (States, Rules, Strategies, VOs), que es donde vive la lógica que importa.
- **Command bus** (`dispatch(new MovePiezaCommand)` + handler). Una indirección más sin ganancia: la Action ya es el handler, se inyecta y se llama.
- **Repository para todo.** Envolver Eloquent sin motivo es lo que el prompt pide no hacer; solo agrega archivos.
- **Idempotencia solo con el header.** No cubre el reenvío tras perder la respuesta con otro key, ni dos operadores distintos sobre el mismo objeto: por eso va también la idempotencia natural del dominio.

## Consecuencias

- Cada caso de uso tiene **un archivo** con nombre de regla, y su test de feature se llama igual: un agente encuentra el comportamiento por nombre.
- Las reglas puras tienen unit tests rápidos (sin base); los casos de uso, tests de feature contra MySQL real (la base de tests, nunca la de desarrollo).
- Hay más clases chicas que en un Laravel plano. Se compensa con nombres del dominio y con el `README.md` de cada módulo.
- Los modelos Eloquent en Domain son una excepción consciente, acotada por los tests de arquitectura (el resto del Domain no puede usar framework).
