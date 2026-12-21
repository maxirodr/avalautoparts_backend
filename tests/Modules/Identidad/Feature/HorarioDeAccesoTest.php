<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Identidad\Domain\Models\RegistroActividad;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Shared\Calendario\Feriado;
use Carbon\CarbonImmutable;
use Database\Seeders\E2eUsuariosSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

const HORARIO_DE_OFICINA = [['dias' => [1, 2, 3, 4, 5], 'desde' => '08:00', 'hasta' => '18:00']];

beforeEach(function (): void {
    sembrarBase();
    aLas('2026-12-21 10:00');
});

/** Hora de Argentina. El 2026-12-21 es lunes. */
function aLas(string $momento): void
{

    test()->travelTo(CarbonImmutable::parse($momento, 'America/Argentina/Buenos_Aires')->utc());
}

function entrarComo(User $user, string $password = 'password'): TestResponse
{
    app('auth')->forgetGuards();

    return test()->postJson('/api/v1/identidad/login', [
        'usuario' => $user->email, 'password' => $password, 'sucursal' => ubicacion('Centro')->uuid,
    ], ['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA]);
}

function vendedorConHorario(?array $franjas = HORARIO_DE_OFICINA): User
{
    Rol::query()->where('nombre', 'Vendedor')->firstOrFail()->update(['franja_acceso' => $franjas]);

    return usuarioConRolInicial('Vendedor', ['name' => 'Persona con Horario']);
}

/** @return list<int> */
function avisadosDelIntento(): array
{
    return DB::table('avisos_destinatarios')->join('avisos', 'avisos.id', '=', 'aviso_id')->where('tipo', 'fuera_de_horario')
        ->where('canal', 'sistema')->orderBy('user_id')->pluck('user_id')->map(fn (mixed $id): int => (int) $id)->all();
}

it('dentro de su franja entra y no se avisa nada', function (): void {
    entrarComo(vendedorConHorario())->assertOk();

    expect(Aviso::query()->where('tipo', 'fuera_de_horario')->exists())->toBeFalse();
});

it('fuera de su franja no entra, queda en el registro y se avisa al administrador general', function (): void {
    $administrador = usuarioConRolInicial('Administrador');
    $persona = vendedorConHorario();
    aLas('2026-12-21 22:15');

    entrarComo($persona)->assertForbidden()->assertJsonPath('errors.acceso', 'fuera_de_horario');

    $registro = RegistroActividad::query()->where('accion', 'auth.fuera_de_horario')->sole();
    expect($registro->user_id)->toBe($persona->id)
        ->and(avisadosDelIntento())->toBe([$administrador->id])
        ->and(Aviso::query()->where('tipo', 'fuera_de_horario')->sole()->cuerpo)->toContain('Persona con Horario')->toContain('22:15');
    $this->assertGuest('web');
});

it('con la contraseña mal no se dice nada del horario ni se avisa', function (): void {
    usuarioConRolInicial('Administrador');
    $persona = vendedorConHorario();
    aLas('2026-12-21 22:15');

    entrarComo($persona, 'otra-cosa')->assertUnprocessable()->assertJsonMissingPath('errors.acceso');

    expect(avisadosDelIntento())->toBe([]);
});

it('varios intentos de la misma persona en el día son un solo aviso, y todos quedan en el registro', function (): void {
    usuarioConRolInicial('Administrador');
    $persona = vendedorConHorario();
    aLas('2026-12-21 22:15');

    entrarComo($persona)->assertForbidden();
    entrarComo($persona)->assertForbidden();

    expect(Aviso::query()->where('tipo', 'fuera_de_horario')->count())->toBe(1)
        ->and(RegistroActividad::query()->where('accion', 'auth.fuera_de_horario')->count())->toBe(2);
});

it('el cliente elige a quién le llega el aviso: personas o roles', function (): void {
    actingAsRolInicial('Administrador');
    $elegida = User::factory()->create();
    $supervisor = usuarioConRolInicial('Supervisión y dirección');
    $persona = vendedorConHorario();

    $this->putJson('/api/v1/avisos/suscripciones/fuera_de_horario', [
        'personas' => [$elegida->uuid],
        'roles' => [Rol::query()->where('nombre', 'Supervisión y dirección')->value('uuid')],
        'permisos' => [],
    ])->assertOk()->assertJsonPath('data.personas.0.uuid', $elegida->uuid)->assertJsonPath('data.roles.0.nombre', 'Supervisión y dirección');
    $this->getJson('/api/v1/avisos/suscripciones/fuera_de_horario')->assertOk()->assertJsonCount(1, 'data.personas');

    aLas('2026-12-21 22:15');
    entrarComo($persona)->assertForbidden();

    expect(avisadosDelIntento())->toBe([$elegida->id, $supervisor->id]);
});

it('no se elige a alguien que no existe ni lo elige quien no pone los horarios', function (): void {
    actingAsWithPermissions(['identidad.franjas']);
    $nadie = ['personas' => ['019b0000-0000-7000-8000-000000000000'], 'roles' => [], 'permisos' => []];
    $this->putJson('/api/v1/avisos/suscripciones/fuera_de_horario', $nadie)->assertUnprocessable()->assertJsonPath('errors.regla', 'destinatario_inexistente');

    actingAsWithPermissions(['identidad.usuarios']);
    $this->getJson('/api/v1/avisos/suscripciones/fuera_de_horario')->assertForbidden();
    $this->putJson('/api/v1/avisos/suscripciones/fuera_de_horario', $nadie)->assertForbidden();
});

it('con dos roles entra si alguno lo deja entrar a esa hora', function (): void {
    $persona = vendedorConHorario();
    $persona->roles()->attach(Rol::query()->where('nombre', 'Buscador')->value('id'));
    aLas('2026-12-21 22:15');

    entrarComo($persona)->assertOk();
});

it('un feriado se trata como domingo', function (): void {
    $persona = vendedorConHorario();
    Feriado::query()->create(['fecha' => '2026-12-21', 'descripcion' => 'Feriado de prueba']);
    Cache::flush();

    entrarComo($persona)->assertForbidden();
});

it('la sesión abierta se cierra en el próximo pedido cuando termina la franja, sin avisar a nadie', function (): void {
    usuarioConRolInicial('Administrador');
    $persona = vendedorConHorario();
    aLas('2026-12-21 17:50');
    entrarComo($persona)->assertOk();
    $origen = ['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA];
    $this->getJson('/api/v1/identidad/me', $origen)->assertOk();

    aLas('2026-12-21 18:00');
    app('auth')->forgetGuards();
    $this->getJson('/api/v1/identidad/me', $origen)->assertUnauthorized()->assertJsonPath('errors.acceso', 'fuera_de_horario');

    expect(RegistroActividad::query()->where('accion', 'auth.sesion_fuera_de_horario')->count())->toBe(1)
        ->and(avisadosDelIntento())->toBe([]);
});

it('quien pone los horarios guarda la franja de un rol y rige desde ese momento', function (): void {
    $rol = Rol::query()->where('nombre', 'Vendedor')->firstOrFail();
    $persona = usuarioConRolInicial('Vendedor');
    aLas('2026-12-21 22:15');

    actingAsWithPermissions(['identidad.franjas']);
    $this->putJson("/api/v1/identidad/roles/{$rol->uuid}/franja", ['franjas' => [['dias' => [5, 1, 2, 3, 4], 'desde' => '08:00', 'hasta' => '18:00']]])
        ->assertOk()->assertJsonPath('data.roles', fn (array $roles): bool => collect($roles)->firstWhere('nombre', 'Vendedor')['resumen'] === 'lun a vie de 08:00 a 18:00');

    entrarComo($persona)->assertForbidden();
    expect(RegistroActividad::query()->where('accion', 'identidad.franja_cambiada')->sole()->detalle)
        ->toMatchArray(['rol' => 'Vendedor', 'antes' => 'Cualquier horario', 'despues' => 'lun a vie de 08:00 a 18:00']);
});

it('una franja mal cargada no se guarda', function (array $franjas, string $campo): void {
    actingAsWithPermissions(['identidad.franjas']);
    $uuid = Rol::query()->where('nombre', 'Vendedor')->value('uuid');

    $this->putJson("/api/v1/identidad/roles/{$uuid}/franja", ['franjas' => $franjas])->assertUnprocessable()->assertJsonValidationErrors($campo);
})->with([
    'sin franjas' => [[], 'franjas'],
    'sin días' => [[['dias' => [], 'desde' => '08:00', 'hasta' => '18:00']], 'franjas.0.dias'],
    'día que no existe' => [[['dias' => [8], 'desde' => '08:00', 'hasta' => '18:00']], 'franjas.0.dias.0'],
    'sale antes de entrar' => [[['dias' => [1], 'desde' => '18:00', 'hasta' => '08:00']], 'franjas.0.hasta'],
    'hora que no existe' => [[['dias' => [1], 'desde' => '25:00', 'hasta' => '26:00']], 'franjas.0.desde'],
]);

it('sin el casillero de horarios no se ven ni se cambian', function (): void {
    actingAsWithPermissions(['identidad.usuarios']);

    $this->getJson('/api/v1/identidad/franjas')->assertForbidden();
    $this->putJson('/api/v1/identidad/roles/'.Rol::query()->value('uuid').'/franja', ['franjas' => null])->assertForbidden();
});

it('dejar sin entrada libre al último administrador general pide confirmarlo', function (): void {
    actingAsRolInicial('Administrador');
    $rol = Rol::query()->where('nombre', 'Administrador')->firstOrFail();
    $ruta = "/api/v1/identidad/roles/{$rol->uuid}/franja";

    $this->putJson($ruta, ['franjas' => HORARIO_DE_OFICINA])->assertConflict()
        ->assertJsonPath('errors.confirmacion.tipo', 'administrador_general_con_horario');
    expect($rol->refresh()->franja_acceso)->toBeNull();

    $this->putJson($ruta, ['franjas' => HORARIO_DE_OFICINA, 'confirmado' => true])->assertOk();
    expect($rol->refresh()->franja_acceso)->toBe(HORARIO_DE_OFICINA);
});

it('si otro administrador general entra a cualquier hora no hace falta confirmar', function (): void {
    actingAsRolInicial('Administrador');
    usuarioConPermisos(['identidad.administrar_todo']);
    $uuid = Rol::query()->where('nombre', 'Administrador')->value('uuid');

    $this->putJson("/api/v1/identidad/roles/{$uuid}/franja", ['franjas' => HORARIO_DE_OFICINA])->assertOk();
});

it('el usuario de prueba fuera de horario no entra a ninguna hora', function (string $momento): void {
    config(['security.e2e_password' => 'clave-de-prueba']);
    $this->seed(E2eUsuariosSeeder::class);
    aLas($momento);

    entrarComo(User::query()->where('email', 'fuera-de-horario@e2e.test')->firstOrFail(), 'clave-de-prueba')
        ->assertForbidden()->assertJsonPath('errors.acceso', 'fuera_de_horario');
})->with(['un lunes a la mañana' => '2026-12-21 10:00', 'un domingo a la noche' => '2026-12-27 23:30']);
