<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Identidad\Application\Actions\SyncCatalogoPermisosAction;
use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\AutorizacionResuelta;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use App\Modules\Identidad\Contracts\SujetoDeAutorizacion;
use App\Modules\Identidad\Database\Seeders\MatrizInicialSeeder;
use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Shared\Auth\Actor;
use App\Shared\Auth\Origen;
use App\Shared\Permisos\Area as AreaInicial;
use App\Shared\Permisos\CatalogoPermisos;
use App\Shared\Permisos\PermisoDeclarado;
use Illuminate\Support\Facades\DB;

/** Pedido de prueba que autoriza Supervisión: Solo lectura lo ve sin poder resolverlo. */
final class PedidoQueVeSoloLectura implements ManejadorDeAutorizacion
{
    public function tipo(): string
    {
        return 'prueba_solo_lectura';
    }

    public function nombre(): string
    {
        return 'Acción de prueba';
    }

    public function permisoQueAutoriza(): string
    {
        return 'casos.autorizar_anulacion';
    }

    public function sePuedeDesactivar(): bool
    {
        return true;
    }

    public function alAprobar(AutorizacionResuelta $autorizacion): void {}

    public function alRechazar(AutorizacionResuelta $autorizacion): void {}
}

beforeEach(function (): void {
    sembrarBase();
    app()->tag([PedidoQueVeSoloLectura::class], ManejadorDeAutorizacion::TAG);
});

function pedidoAjeno(): string
{
    $pide = User::factory()->create();

    return (string) app(Autorizaciones::class)->solicitar(new SolicitudDeAutorizacion(
        tipo: 'prueba_solo_lectura',
        sujeto: new SujetoDeAutorizacion('persona', $pide->id, $pide->uuid),
        resumen: 'Algo que pide autorización',
        motivo: 'Motivo de prueba',
        actor: new Actor($pide, Origen::sistema()),
    ))->autorizacionUuid;
}

/** @return list<string> */
function lecturasDeIdentidad(User $persona, string $pedido): array
{
    return [
        '/api/v1/identidad/usuarios', '/api/v1/identidad/usuarios/resumen', '/api/v1/identidad/usuarios/opciones',
        "/api/v1/identidad/usuarios/{$persona->uuid}", '/api/v1/identidad/matriz', '/api/v1/identidad/franjas',
        '/api/v1/identidad/areas', '/api/v1/identidad/autorizaciones/tipos', '/api/v1/parametros', '/api/v1/etiquetas-estado',
        "/api/v1/identidad/autorizaciones/{$pedido}", '/api/v1/identidad/autorizaciones/pendientes',
    ];
}

it('solo lectura ve usuarios, roles, permisos y configuración de Identidad', function (): void {
    $deOtraArea = User::factory()->create(['area_id' => Area::query()->where('nombre', AreaInicial::VENTAS)->value('id')]);
    $pedido = pedidoAjeno();
    actingAsRolInicial(MatrizInicialSeeder::SOLO_LECTURA);

    foreach (lecturasDeIdentidad($deOtraArea, $pedido) as $ruta) {
        $this->getJson($ruta)->assertOk();
    }
});

it('solo lectura ve a todas las personas, sin poder editar ninguna', function (): void {
    User::factory()->count(2)->create(['area_id' => Area::query()->where('nombre', AreaInicial::VENTAS)->value('id')]);
    $mira = actingAsRolInicial(MatrizInicialSeeder::SOLO_LECTURA);

    $this->getJson('/api/v1/identidad/usuarios?per_page=100')->assertOk()
        ->assertJsonCount(User::query()->count(), 'data')
        ->assertJsonPath('data', fn (array $personas): bool => collect($personas)->every(fn (array $p): bool => $p['editable'] === false));
    $this->getJson('/api/v1/identidad/usuarios/opciones')->assertOk()
        ->assertJsonPath('data.roles', fn (array $roles): bool => collect($roles)->every(fn (array $r): bool => $r['asignable'] === false));
    expect($mira->id)->toBeInt();
});

it('solo lectura ve la grilla sin ningún casillero para tildar', function (): void {
    actingAsRolInicial(MatrizInicialSeeder::SOLO_LECTURA);

    $this->getJson('/api/v1/identidad/matriz')->assertOk()
        ->assertJsonPath('data.puede_editar', false)
        ->assertJsonPath('data.permisos', fn (array $permisos): bool => collect($permisos)->every(fn (array $p): bool => $p['editable'] === false));
});

it('solo lectura ve todos los pedidos que esperan, sin poder resolverlos', function (): void {
    $pedido = pedidoAjeno();
    actingAsRolInicial(MatrizInicialSeeder::SOLO_LECTURA);

    $this->getJson('/api/v1/identidad/autorizaciones/pendientes')->assertOk()
        ->assertJsonPath('data.0.uuid', $pedido)->assertJsonPath('data.0.puede_resolver', false);
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertForbidden();
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/rechazar", ['motivo' => 'No'])->assertForbidden();
});

it('solo lectura no cambia nada de Identidad ni de la configuración', function (): void {
    $persona = User::factory()->create();
    $rol = Rol::query()->where('nombre', 'Vendedor')->firstOrFail();
    $area = Area::query()->firstOrFail();
    actingAsRolInicial(MatrizInicialSeeder::SOLO_LECTURA);
    $antes = DB::table('rol_permiso')->count();

    $this->postJson('/api/v1/identidad/usuarios', ['nombre' => 'Nueva', 'usuario' => 'nueva', 'email' => 'nueva@e2e.test', 'roles' => []])->assertForbidden();
    $this->patchJson("/api/v1/identidad/usuarios/{$persona->uuid}", ['nombre' => 'Otro'])->assertForbidden();
    $this->putJson("/api/v1/identidad/usuarios/{$persona->uuid}/roles", ['roles' => [$rol->uuid]])->assertForbidden();
    $this->putJson("/api/v1/identidad/usuarios/{$persona->uuid}/ajustes/stock.consultar", ['efecto' => 'concede', 'motivo' => 'x'])->assertForbidden();
    $this->deleteJson("/api/v1/identidad/usuarios/{$persona->uuid}/ajustes/stock.consultar")->assertForbidden();
    $this->putJson('/api/v1/identidad/matriz', ['cambios' => []])->assertForbidden();
    $this->postJson('/api/v1/identidad/roles', ['nombre' => 'Rol nuevo'])->assertForbidden();
    $this->patchJson("/api/v1/identidad/roles/{$rol->uuid}", ['nombre' => 'Otro'])->assertForbidden();
    $this->deleteJson("/api/v1/identidad/roles/{$rol->uuid}")->assertForbidden();
    $this->putJson("/api/v1/identidad/roles/{$rol->uuid}/franja", ['franjas' => null])->assertForbidden();
    $this->putJson("/api/v1/identidad/areas/{$area->uuid}/administradores", ['personas' => []])->assertForbidden();
    $this->putJson('/api/v1/identidad/autorizaciones/tipos/prueba_solo_lectura', ['requiere' => false])->assertForbidden();
    $this->putJson('/api/v1/parametros/identidad.sesion.horas_turno', ['valor' => 1])->assertForbidden();
    $etiqueta = DB::table('etiquetas_estado')->insertGetId(['maquina' => 'prueba.solo_lectura', 'valor' => 'rojo', 'etiqueta' => 'Rojo', 'color' => 'rojo', 'orden' => 1]);
    $this->putJson("/api/v1/etiquetas-estado/{$etiqueta}", ['etiqueta' => 'x', 'color' => 'rojo'])->assertForbidden();

    expect($persona->refresh()->name)->not->toBe('Otro')
        ->and(DB::table('rol_permiso')->count())->toBe($antes);
});

it('los demás roles de arranque no ven lo de Identidad que no administran', function (string $rol): void {
    $persona = User::factory()->create();
    $pedido = pedidoAjeno();
    actingAsRolInicial($rol);

    foreach (lecturasDeIdentidad($persona, $pedido) as $ruta) {
        if (str_ends_with($ruta, '/pendientes')) {
            $this->getJson($ruta)->assertOk()->assertJsonPath('data', fn (array $pedidos): bool => collect($pedidos)->every(fn (array $p): bool => $p['puede_resolver']));

            continue;
        }
        if ($rol === 'Supervisión y dirección' && str_contains($ruta, '/autorizaciones/')) {
            continue; // autoriza ese tipo de pedido: lo ve por eso, no por consultar
        }
        if ($ruta === "/api/v1/identidad/autorizaciones/{$pedido}") {
            $this->getJson($ruta)->assertNotFound(); // un pedido ajeno responde como uno que no existe

            continue;
        }
        $this->getJson($ruta)->assertForbidden();
    }
})->with(['Supervisión y dirección', 'Vendedor', 'Predio', 'Buscador', 'Depósito y logística', 'Administración', 'Facturación']);

it('solo lectura recibe el casillero de consultar; nadie más', function (): void {
    $titulares = Rol::query()->whereHas('permisos', fn ($q) => $q->where('clave', 'identidad.consultar'))->orderBy('nombre')->pluck('nombre')->all();

    expect($titulares)->toBe([MatrizInicialSeeder::SOLO_LECTURA]);
});

it('un permiso de lectura nuevo llega a los roles de solo lectura, y si el cliente se lo saca no vuelve', function (): void {
    $catalogo = app(CatalogoPermisos::class);
    $catalogo->registrar(PermisoDeclarado::lectura('prueba.ver_algo', AreaInicial::SISTEMA, 'Ver algo de un módulo nuevo'));
    $catalogo->registrar(PermisoDeclarado::escritura('prueba.cambiar_algo', AreaInicial::SISTEMA, 'Cambiar algo de un módulo nuevo'));
    $soloLectura = Rol::query()->where('nombre', MatrizInicialSeeder::SOLO_LECTURA)->firstOrFail();
    $sync = app(SyncCatalogoPermisosAction::class);

    $sync->execute();
    expect($soloLectura->permisos()->pluck('clave')->all())->toContain('prueba.ver_algo')->not->toContain('prueba.cambiar_algo')
        ->and(Rol::query()->where('nombre', 'Vendedor')->firstOrFail()->permisos()->where('clave', 'prueba.ver_algo')->exists())->toBeFalse();

    $soloLectura->permisos()->detach(DB::table('permisos')->where('clave', 'prueba.ver_algo')->value('id'));
    $sync->execute();
    expect($soloLectura->permisos()->where('clave', 'prueba.ver_algo')->exists())->toBeFalse();
});

it('el administrador del sistema no ve los pedidos de autorización ajenos: bandeja vacía y el mismo 404 que uno que no existe', function (): void {
    $pedido = pedidoAjeno();
    actingAsRolInicial('Administrador');

    $this->getJson('/api/v1/identidad/autorizaciones/pendientes')->assertOk()->assertJsonCount(0, 'data');
    $ajeno = $this->getJson("/api/v1/identidad/autorizaciones/{$pedido}");
    $inexistente = $this->getJson('/api/v1/identidad/autorizaciones/019b0000-0000-7000-8000-000000000000');
    $ajeno->assertNotFound();
    expect($ajeno->json())->toBe($inexistente->json())->and($inexistente->status())->toBe(404);
});
