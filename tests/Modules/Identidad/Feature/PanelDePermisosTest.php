<?php

declare(strict_types=1);

use App\Modules\Identidad\Domain\Models\RegistroActividad;
use App\Modules\Identidad\Domain\Models\Rol;
use Illuminate\Support\Facades\Route;

beforeEach(fn () => sembrarBase());

/** @return list<string> */
function permisosDe(string $rol): array
{
    return Rol::query()->where('nombre', $rol)->firstOrFail()->permisos()->pluck('clave')->sort()->values()->all();
}

function columna(string $rol, array $permisos): array
{
    return ['uuid' => Rol::query()->where('nombre', $rol)->value('uuid'), 'permisos' => array_values($permisos)];
}

it('muestra la grilla solo a quien administra roles', function (): void {
    actingAsRolInicial('Administrador');
    $this->getJson('/api/v1/identidad/matriz')
        ->assertOk()
        ->assertJsonPath('data.puede_tocar_protegidos', true)
        ->assertJsonPath('data.roles.0.nombre', 'Administrador');

    actingAsRolInicial('Vendedor');
    $this->getJson('/api/v1/identidad/matriz')->assertForbidden()->assertJsonPath('errors.acceso', 'sin_permiso');
});

it('al destildar un permiso, la siguiente request de esa persona ya da 403 (sin reloguear ni esperar la cache)', function (): void {
    Route::middleware(['api', 'auth:sanctum', 'permiso:ventas.crear'])->get('/api/v1/_test/venta', fn () => ['ok' => true]);
    $vendedor = usuarioConRolInicial('Vendedor');
    $admin = usuarioConRolInicial('Administrador');

    $this->actingAs($vendedor)->getJson('/api/v1/_test/venta')->assertOk();

    $this->actingAs($admin)->putJson('/api/v1/identidad/matriz', [
        'roles' => [columna('Vendedor', array_diff(permisosDe('Vendedor'), ['ventas.crear']))],
    ])->assertOk()->assertJsonPath('message', 'Se guardaron los cambios. Rigen desde ahora.');

    $this->actingAs($vendedor)->getJson('/api/v1/_test/venta')->assertForbidden();
    expect(RegistroActividad::query()->where('accion', 'identidad.matriz_cambiada')->value('detalle'))
        ->toMatchArray(['rol' => 'Vendedor', 'quitados' => ['ventas.crear'], 'agregados' => []]);
});

it('transfiere caso complicado de un rol a otro en una sola operación', function (): void {
    actingAsRolInicial('Administrador');

    $this->putJson('/api/v1/identidad/matriz', ['roles' => [
        columna('Supervisión y dirección', array_diff(permisosDe('Supervisión y dirección'), ['casos.marcar_complicado'])),
        columna('Administración', [...permisosDe('Administración'), 'casos.marcar_complicado']),
    ]])->assertOk();

    expect(permisosDe('Administración'))->toContain('casos.marcar_complicado')
        ->and(permisosDe('Supervisión y dirección'))->not->toContain('casos.marcar_complicado');
});

it('solo el administrador general toca los permisos protegidos', function (): void {
    actingAsWithPermissions(['identidad.roles']);

    $this->putJson('/api/v1/identidad/matriz', ['roles' => [
        columna('Administración', [...permisosDe('Administración'), 'casos.marcar_complicado']),
    ]])->assertForbidden()->assertJsonPath('message', 'Solo el administrador general cambia los permisos protegidos.');

    expect(permisosDe('Administración'))->not->toContain('casos.marcar_complicado');
});

it('un rol de solo lectura no admite permisos de escritura', function (): void {
    actingAsRolInicial('Administrador');

    $this->putJson('/api/v1/identidad/matriz', ['roles' => [
        columna('Solo lectura', [...permisosDe('Solo lectura'), 'ventas.crear']),
    ]])->assertUnprocessable()->assertJsonPath('errors.regla', 'rol_solo_lectura');
});

it('no deja el sistema sin administrador general', function (): void {
    actingAsRolInicial('Administrador');

    $this->putJson('/api/v1/identidad/matriz', ['roles' => [
        columna('Administrador', array_diff(permisosDe('Administrador'), ['identidad.administrar_todo'])),
    ]])->assertUnprocessable()->assertJsonPath('errors.regla', 'sin_administrador_general');

    expect(permisosDe('Administrador'))->toContain('identidad.administrar_todo');
});

it('combina dos roles en uno nuevo con la suma de sus permisos', function (): void {
    actingAsRolInicial('Administrador');
    $buscador = Rol::query()->where('nombre', 'Buscador')->value('uuid');
    $predio = Rol::query()->where('nombre', 'Predio')->value('uuid');

    $this->postJson('/api/v1/identidad/roles', ['nombre' => 'Buscador y desarmador', 'basado_en' => [$buscador, $predio]])
        ->assertCreated()
        ->assertJsonPath('message', 'Se creó el rol «Buscador y desarmador».');

    expect(permisosDe('Buscador y desarmador'))->toBe(collect([...permisosDe('Buscador'), ...permisosDe('Predio')])->unique()->sort()->values()->all());
});

it('divide un rol: el nuevo nace con sus permisos y se ajusta tildando', function (): void {
    actingAsRolInicial('Administrador');

    $this->postJson('/api/v1/identidad/roles', ['nombre' => 'Recepción', 'basado_en' => [Rol::query()->where('nombre', 'Predio')->value('uuid')]])->assertCreated();
    $this->putJson('/api/v1/identidad/matriz', ['roles' => [columna('Recepción', ['predio.recibir', 'predio.ubicar'])]])->assertOk();

    expect(permisosDe('Recepción'))->toBe(['predio.recibir', 'predio.ubicar'])
        ->and(permisosDe('Predio'))->toContain('ordenes.trabajar');
});

it('no borra ni renombra un rol fijo', function (): void {
    actingAsRolInicial('Administrador');
    $fijo = Rol::query()->where('nombre', 'Administrador')->value('uuid');

    $this->deleteJson("/api/v1/identidad/roles/{$fijo}")->assertUnprocessable()->assertJsonPath('errors.regla', 'rol_fijo');
    $this->patchJson("/api/v1/identidad/roles/{$fijo}", ['nombre' => 'Otro'])->assertUnprocessable()->assertJsonPath('errors.regla', 'rol_fijo');
});

it('no borra un rol que todavía tiene personas, y sí uno vacío', function (): void {
    actingAsRolInicial('Administrador');
    usuarioConRolInicial('Buscador');

    $this->deleteJson('/api/v1/identidad/roles/'.Rol::query()->where('nombre', 'Buscador')->value('uuid'))
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'rol_con_personas');
    $this->deleteJson('/api/v1/identidad/roles/'.Rol::query()->where('nombre', 'Colaborador externo')->value('uuid'))->assertOk();
});

it('marca un rol como fijo solo el administrador general', function (): void {
    actingAsWithPermissions(['identidad.roles']);
    $vendedor = Rol::query()->where('nombre', 'Vendedor')->value('uuid');

    $this->patchJson("/api/v1/identidad/roles/{$vendedor}", ['fijo' => true])->assertForbidden();

    actingAsRolInicial('Administrador');
    $this->patchJson("/api/v1/identidad/roles/{$vendedor}", ['fijo' => true])->assertOk();
    expect(Rol::query()->where('nombre', 'Vendedor')->value('fijo'))->toBeTrue();
});
