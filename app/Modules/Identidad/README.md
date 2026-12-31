# Módulo `Identidad`

**De qué se ocupa:** Usuarios, roles, la matriz de permisos editable, registro de actividad y horarios de acceso. Incluye el login (Sanctum SPA con cookie).

**Sección del documento del sistema (v2.1):** §5

Arquitectura: `docs/arquitectura.md` §4, ADR-002 (límites del módulo) y ADR-003 (capas). Nombres: ADR-001.

## Estructura

| Carpeta | Qué va | Visibilidad |
|---|---|---|
| `Contracts/` | Interfaces chicas (una por capacidad) + DTOs de lectura `readonly`. Nunca modelos Eloquent. | **pública** |
| `Events/` | Eventos de dominio que publica el módulo. | **pública** |
| `Http/` | Controllers delgados, FormRequests, API Resources. Rutas en `Http/routes.php`: se montan solas bajo `/api/v1` con el grupo `api`; usar prefijo `identidad/...`. | privada |
| `Application/` | Actions (un caso de uso por clase, `execute(DTO, Actor)`), DTOs, Queries (query objects). | privada |
| `Domain/` | Models, Enums, Value Objects, States, Strategies, Rules puras, excepciones, puertos. Sin `Illuminate\Http` ni facades. | privada |
| `Infrastructure/` | Implementaciones de Contracts y puertos, adapters externos, Repositories (solo si hacen falta), Listeners. | privada |
| `Database/` | `Migrations/` (se cargan solas), `Seeders/`, `Factories/` del módulo. Solo datos ficticios. | privada |
| `Providers/` | `IdentidadServiceProvider`: se descubre solo; bindings, listeners y scheduler del módulo. | privada |

Dependencias solo hacia adentro: `Http → Application → Domain`; `Infrastructure` implementa puertos de `Domain` / `Contracts`. Otro módulo solo importa `Contracts` y `Events` de este, nunca sus tablas. Lo verifican `tests/Architecture/*`.

Tests del módulo: `tests/Modules/Identidad/{Unit,Feature}`, con nombres que digan la regla.

## Reglas del módulo

Fuente: §5.1, §5.2, C.0, C.11 y ADR-004.

- **Permisos efectivos** = (unión de los roles activos ∪ ajustes "concede") − ajustes "quita". El ajuste personal que quita **gana** sobre el rol (§5.2, DN-11). Un rol de solo lectura aporta solo permisos de lectura; un colaborador externo pierde los protegidos y los de administración; una persona desactivada no tiene ninguno. Cache por usuario invalidada por `PermisosCambiados` (después del commit): destildar en el panel rige en la request siguiente.
- **Los roles son datos**, nunca código. La matriz de arranque (`MatrizInicialSeeder`) corre una sola vez; a partir de ahí es del cliente.
- **Permisos protegidos** (caso complicado): solo los toca el administrador general (`identidad.administrar_todo`). Nunca queda el sistema sin administrador general.
- **Rol fijo**: no se borra ni se renombra; solo el administrador general marca un rol como fijo. No se borra un rol con personas.
- **Solo lectura**: `identidad.consultar` (lectura, solo en el rol Solo lectura: el Administrador ve esas pantallas por sus permisos de escritura y no ve los pedidos de autorización ajenos) abre todo lo de mirar de Identidad y de la configuración: Usuarios (todas las personas, de cualquier área, con `editable: false`), la grilla (`puede_editar: false`), horarios, áreas, qué pide autorización, parámetros, palabras de los estados y todos los pedidos que esperan (`puede_resolver: false`). Ninguna escritura. `SyncCatalogoPermisosAction` le tilda a los roles de solo lectura cada permiso de lectura nuevo, solo al crearlo.
- **Usuarios**: el correo es obligatorio y único. Al dar de alta sale un correo con el enlace para que la persona elija su contraseña (valor inicial, DH-23 abierta). Desactivar no borra: pierde el acceso y se le cierran las sesiones. Cada ajuste personal guarda motivo y quién lo hizo.
- **Administradores por área**: los nombra quien tiene `identidad.delegar`. Ven y tocan solo a la gente de su área, dan solo permisos y roles de su área, y no se tocan a sí mismos ni a otro administrador. No tienen casillero en la matriz: la pantalla la protege `administra_personas`, y el perfil lo dice en `administra_personas`.
- **Panel de permisos del administrador de un área** (ADR-004 §5, H-SIS-12): `panel_de_permisos` lo deja entrar a `matriz.show`, `matriz.update`, `roles.store` y `roles.update`; borrar roles y los horarios siguen con sus casilleros. Ve solo las columnas de los roles de sus áreas y las filas de los permisos de sus áreas, sin protegidos ni los del administrador general (`por_area: true`). Tilda y destilda solo eso: lo que el rol tiene de otras áreas queda como está, y tildar un permiso que no administra da 403 sin cambiar nada. No toca roles fijos ni roles que tiene él mismo (`editable: false`, 403). Crea roles solo en un área suya (`area` obligatorio para él). Un rol de otra área responde igual que uno que no existe: 404 por la URL y `rol_inexistente` dentro de la grilla.
- **Entrar**: usuario (o correo) + contraseña + sucursal. Misma respuesta con usuario inexistente, contraseña mala o persona desactivada. Los códigos de `errors.regla` están en `docs/seguridad.md` §2.1. Límite: 5 intentos por usuario+IP y 20 por IP por minuto. La sesión dura hasta el fin del turno (parámetro `identidad.sesion.horas_turno`). La sucursal se cambia sin volver a entrar; si la persona tiene sucursales asignadas, solo esas.
- **Recuperación**: solo por correo, por la cola `mail`; la respuesta es la misma exista o no el correo.
- **Registro de actividad**: entradas, salidas y cambios de la matriz (con lo agregado y lo quitado). Nunca la contraseña.
  Otro módulo registra lo suyo con `RegistradorDeActividad::registrar(new HechoDeActividad(...))`; con `excepcion: true` aparece en el filtro de excepciones. Toda ruta con permiso que modifica queda registrada aunque el módulo no haga nada.

## Cargas largas que se guardan solas

El módulo dueño declara sus cargas en `Contracts/{Modulo}Borrador.php` (enum `BorradorDelModulo`, se descubre solo): el valor es el `tipo` de `/api/v1/borradores/{tipo}/{clave}` y `permiso()` es el de hacer esa carga. Sin ese permiso, o con un tipo que nadie declaró, guardar y descartar dan 403. Siempre es sobre lo propio.

## Cómo protege una ruta otra línea

```php
// app/Modules/Stock/Contracts/StockPermiso.php declara el permiso (enum que implementa PermisoDelModulo).
Route::middleware(['auth:sanctum', Permiso::requiere(StockPermiso::Mover)])   // basta con uno de los listados
    ->post('stock/movimientos', [MovimientosController::class, 'store'])->name('stock.movimientos.store');
// En código: $user->can('stock.mover') o app(PermisoResolver::class)->tiene($userId, StockPermiso::Mover)
// Campo que depende de un permiso: CamposConPermiso::siPuede($request, StockPermiso::VerPrecios, fn () => $this->precio)
```

Toda ruta de `/api/v1` sin `permiso:` rompe `tests/Feature/Http/CoberturaDeAutorizacionTest.php` (salvo las listadas ahí). En los tests: `actingAsWithPermissions(['stock.mover'])` o `actingAsRolInicial('Vendedor')` (helpers en `tests/Helpers/identidad.php`, después de `sembrarBase()`).

## Cómo pide otra línea la autorización de un superior

La acción queda esperando hasta que alguien con el permiso del tipo la aprueba; recién ahí se aplica (§6.5). Identidad pone la bandeja, los avisos, la huella en el registro y el "se aplica una sola vez". El módulo dueño pone qué se hace. Ejemplo para anular un caso:

```php
// 1. El tipo, en el módulo dueño (Casos\Infrastructure\Autorizaciones\AnulacionDeCaso).
final readonly class AnulacionDeCaso implements ManejadorDeAutorizacion
{
    public function __construct(private AnularCasoAction $anular) {}

    public function tipo(): string { return 'anular_caso'; }
    public function nombre(): string { return 'Anular un caso'; }
    public function permisoQueAutoriza(): CasosPermiso { return CasosPermiso::AutorizarAnulacion; }
    public function sePuedeDesactivar(): bool { return false; }

    // Corre dentro de la transacción de la aprobación. Volver a validar el estado del caso:
    // si lanza ReglaDeNegocioException, el pedido sigue pendiente y quien autoriza ve el mensaje.
    public function alAprobar(AutorizacionResuelta $a): void
    {
        $this->anular->execute($a->sujeto->id, $a->motivoSolicitud, autorizacionId: $a->id, actor: $a->actor);
    }

    public function alRechazar(AutorizacionResuelta $a): void {}
}

// 2. En CasosServiceProvider::register().
$this->app->tag([AnulacionDeCaso::class], ManejadorDeAutorizacion::TAG);

// 3. En la Action que atiende el botón (su ruta exige el permiso para pedir: casos.anular).
$resultado = $this->autorizaciones->solicitar(new SolicitudDeAutorizacion(
    tipo: 'anular_caso',
    sujeto: new SujetoDeAutorizacion('caso', $caso->id, $caso->uuid),
    resumen: "Anular el caso {$caso->rp}",
    motivo: $motivo,
    actor: $actor,
));
// $resultado->aplicada: ya se hizo (el cliente configuró que no pide autorización).
// $resultado->autorizacionUuid: quedó esperando. pendienteDe('anular_caso', 'caso', $caso->id) lo recupera en la ficha.
```

- Nadie autoriza su propio pedido, aunque tenga el permiso (seguridad §2).
- Un solo pedido pendiente por tipo y sujeto: pedirlo de nuevo devuelve el que está esperando.
- `AutorizacionResuelta::$id` es la FK a `autorizaciones` que guarda la fila que la usó; es null si no hizo falta autorización.
- `alAprobar` no manda correos ni llama servicios externos: si hace falta, eventos después del commit.
- Qué acciones piden autorización lo cambia quien tiene `parametros.editar`, salvo las que declaran `sePuedeDesactivar() = false`.

## Horario de acceso

- Cada rol tiene `franja_acceso`: `null` (cualquier horario, el valor de arranque) o una o más franjas. Con varios roles vale la unión. Hora de Argentina, calculada en el servidor.
- Se controla al entrar (403) y en cada pedido: si la franja terminó, la sesión se cierra en el próximo (401). Los dos llevan `errors.acceso = fuera_de_horario`. Solo el intento de entrar se avisa; el cierre de la sesión queda en el registro.
- A quién se avisa: `PUT avisos/suscripciones/fuera_de_horario`. Sin elegir, a los administradores generales.
- Usuario de prueba `fuera-de-horario@e2e.test` (`E2eUsuariosSeeder`): su único rol no tiene ninguna franja, así que nunca entra. Desde el panel no se puede cargar un rol así: son una franja como mínimo o cualquier horario.

## El inicio de cada persona

`GET identidad/inicio` arma dónde abre, hasta cuatro accesos y los números, según los permisos efectivos. Cada módulo suma lo suyo **cuando su pantalla existe**: así no hay accesos que no llevan a ningún lado.

- Pantallas: un enum `Contracts/{Modulo}Inicio.php` que implementa `App\Shared\Inicio\InicioDelModulo`; se descubre solo (ver `IdentidadInicio`).
- Números: una clase que implementa `App\Shared\Inicio\NumerosDeInicio`, con el tag `NumerosDeInicio::TAG` en el provider. Solo datos reales.

Valores acordados para la primera entrega (DH-19). `abre` decide dónde entra quien tiene varios roles: gana el menor.

Si a la persona le tocan más de cuatro accesos, entra primero uno de cada módulo y después el segundo de los que ya tienen uno; los que quedan se muestran por `orden` (DH-30). El módulo de cada acceso es el enum que lo declara. Con las pantallas de la Entrega 2, Supervisión queda con Ocupación del predio, Bajas en trámite, Consulta de stock y Órdenes de desarme; Registro de actividad sigue en su menú (DN-101).

| Módulo | Clave | Nombre | Permiso | `orden` | `abre` |
|---|---|---|---|---|---|
| Predio | `recepcion` | Recepción | `PredioPermiso::Recibir` | 100 | 100 |
| Predio | `ocupacion` | Ocupación del predio | `PredioPermiso::Planificar` | 200 | 200 |
| Casos | `casos` | Casos | `CasosPermiso::Ver` | 300 | 300 |
| Trámites | `tramites`, `obleas`, `catalogo_de_piezas` | Bajas en trámite, Stock de obleas, Catálogo de piezas | los mismos que piden sus pantallas (`TramitesInicio`) | 320 a 340 | — |
| Casos | `logistica` | Logística de vehículos | `CasosPermiso::Logistica` | 400 | 400 |
| Trámites | `obleas_para_pegar` | Obleas para pegar | `StockPermiso::PegarOblea` | 420 | — |
| Stock | `consulta_stock` | Consulta de stock | `StockPermiso::Consultar` | 500 | 500 |
| Stock | `piezas_sugeridas` | Piezas sugeridas | `StockPermiso::ConfirmarPieza` | 510 | — |
| Trámites | `pedir_urgente` | Pedir un trámite urgente | `TramitesPermiso::PedirUrgente` | 530 | — |
| Identidad | `usuarios`, `permisos`, `actividad` | | | 900 a 920 | 900 (`usuarios`) |
