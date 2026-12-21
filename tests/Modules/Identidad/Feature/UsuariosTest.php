<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\RegistroActividad;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Infrastructure\Mail\RecuperarContrasenaMail;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    sembrarBase();
    Mail::fake();
});

function rolUuid(string $nombre): string
{
    return Rol::query()->where('nombre', $nombre)->firstOrFail()->uuid;
}

function areaUuid(string $nombre): string
{
    return Area::query()->where('nombre', $nombre)->firstOrFail()->uuid;
}

/** Simula la request siguiente: los guards no recuerdan al usuario resuelto antes. */
function siguienteRequest(User $user): void
{
    app('auth')->forgetGuards();
    test()->actingAs($user->fresh() ?? $user);
    test()->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
}

it('da de alta a una persona con dos roles, su correo y su sucursal, y le manda el enlace para elegir la contraseña', function (): void {
    $admin = actingAsRolInicial('Administrador');

    $this->postJson('/api/v1/identidad/usuarios', [
        'nombre' => 'Persona Inventada', 'usuario' => 'Persona.Inventada', 'email' => 'Persona@e2e.test',
        'area' => areaUuid('Predio'), 'roles' => [rolUuid('Buscador'), rolUuid('Predio')],
        'sucursales' => [ubicacion('Parque Industrial')->uuid],
    ])
        ->assertCreated()
        ->assertJsonPath('data.usuario', 'persona.inventada')
        ->assertJsonPath('data.email', 'persona@e2e.test')
        ->assertJsonPath('data.area.nombre', 'Predio')
        ->assertJsonPath('data.roles.*.nombre', ['Buscador', 'Predio'])
        ->assertJsonPath('data.sucursales.0.nombre', 'Parque Industrial')
        ->assertJsonPath('data.activo', true);

    Mail::assertQueued(RecuperarContrasenaMail::class, fn (RecuperarContrasenaMail $m): bool => $m->bienvenida && $m->hasTo('persona@e2e.test'));

    $registro = RegistroActividad::query()->where('accion', 'identidad.persona_creada')->sole();
    expect($registro->user_id)->toBe($admin->id)
        ->and($registro->detalle['despues']['roles'])->toBe(['Buscador', 'Predio'])
        ->and(json_encode($registro->detalle))->not->toContain('password');
});

it('el correo es obligatorio y no se repite', function (): void {
    actingAsRolInicial('Administrador');
    User::factory()->create(['email' => 'repetido@e2e.test']);

    $this->postJson('/api/v1/identidad/usuarios', ['nombre' => 'Sin Correo', 'usuario' => 'sin.correo', 'roles' => []])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->postJson('/api/v1/identidad/usuarios', ['nombre' => 'Repetido', 'usuario' => 'repetido', 'email' => 'repetido@e2e.test', 'roles' => []])
        ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Ya hay una persona con ese correo.');
});

it('los permisos de dos roles que se contradicen se suman', function (): void {
    actingAsRolInicial('Administrador');
    $persona = usuarioConRolInicial('Vendedor');

    $this->putJson("/api/v1/identidad/usuarios/{$persona->uuid}/roles", ['roles' => [rolUuid('Vendedor'), rolUuid('Depósito y logística')]])
        ->assertOk()
        ->assertJsonPath('data.permisos', fn (array $p): bool => in_array('ventas.crear', $p, true) && in_array('stock.mover', $p, true));
});

it('cambiar los roles con un clic rige en la request siguiente', function (): void {
    $admin = actingAsRolInicial('Administrador');
    $persona = usuarioConRolInicial('Vendedor');

    $this->putJson("/api/v1/identidad/usuarios/{$persona->uuid}/roles", ['roles' => [rolUuid('Facturación')]])->assertOk();

    siguienteRequest($persona);
    $this->getJson('/api/v1/identidad/me')->assertOk()
        ->assertJsonPath('data.permisos', fn (array $p): bool => in_array('facturacion.cobrar', $p, true) && ! in_array('ventas.crear', $p, true));

    $registro = RegistroActividad::query()->where('accion', 'identidad.roles_de_persona')->sole();
    expect($registro->user_id)->toBe($admin->id)
        ->and($registro->detalle['agregados'])->toBe(['Facturación'])
        ->and($registro->detalle['quitados'])->toBe(['Vendedor']);
});

it('test_ajuste_personal_quitar_gana_sobre_el_rol, con su motivo y quién lo hizo', function (): void {
    $admin = actingAsRolInicial('Administrador');
    $persona = usuarioConRolInicial('Vendedor');

    $this->putJson("/api/v1/identidad/usuarios/{$persona->uuid}/ajustes/ventas.crear", ['efecto' => 'quita'])
        ->assertUnprocessable()->assertJsonValidationErrors('motivo');

    $this->putJson("/api/v1/identidad/usuarios/{$persona->uuid}/ajustes/ventas.crear", ['efecto' => 'quita', 'motivo' => 'Cubre caja esta semana'])
        ->assertOk()
        ->assertJsonPath('data.ajustes.0.efecto', 'quita')
        ->assertJsonPath('data.ajustes.0.otorgado_por', $admin->name)
        ->assertJsonPath('data.permisos', fn (array $p): bool => ! in_array('ventas.crear', $p, true));

    expect(app(PermisoResolver::class)->tiene($persona->id, 'ventas.crear'))->toBeFalse();

    $registro = RegistroActividad::query()->where('accion', 'identidad.ajuste_de_persona')->sole();
    expect($registro->detalle['antes'])->toBeNull()
        ->and($registro->detalle['despues'])->toBe(['efecto' => 'quita', 'motivo' => 'Cubre caja esta semana']);
});

it('suma un acceso puntual sin crear un rol y, al sacar el ajuste, vuelve a regir el rol', function (): void {
    actingAsRolInicial('Administrador');
    $persona = usuarioConRolInicial('Depósito y logística');

    $this->putJson("/api/v1/identidad/usuarios/{$persona->uuid}/ajustes/stock.compactar", ['efecto' => 'concede', 'motivo' => 'Compacta los viernes'])
        ->assertOk()->assertJsonPath('data.permisos', fn (array $p): bool => in_array('stock.compactar', $p, true));

    $this->deleteJson("/api/v1/identidad/usuarios/{$persona->uuid}/ajustes/stock.compactar")
        ->assertOk()->assertJsonPath('data.ajustes', [])
        ->assertJsonPath('data.permisos', fn (array $p): bool => ! in_array('stock.compactar', $p, true));
});

it('desactivar no borra a la persona: pierde el acceso, se le cierran las sesiones y queda registrado', function (): void {
    actingAsRolInicial('Administrador');
    $persona = usuarioConRolInicial('Vendedor', ['usuario' => 'se.va', 'password' => 'clave-de-prueba-1']);

    $this->patchJson("/api/v1/identidad/usuarios/{$persona->uuid}", ['activo' => false])
        ->assertOk()->assertJsonPath('data.activo', false)->assertJsonPath('data.permisos', []);

    expect(User::query()->whereKey($persona->id)->exists())->toBeTrue()
        ->and(RegistroActividad::query()->where('accion', 'identidad.persona_desactivada')->where('entidad_uuid', $persona->uuid)->exists())->toBeTrue();

    $this->deleteJson("/api/v1/identidad/usuarios/{$persona->uuid}")->assertStatus(405);
});

it('edita los datos y guarda el antes y el después', function (): void {
    actingAsRolInicial('Administrador');
    $persona = usuarioConRolInicial('Vendedor', ['name' => 'Nombre Viejo']);

    $this->patchJson("/api/v1/identidad/usuarios/{$persona->uuid}", ['nombre' => 'Nombre Nuevo', 'sucursales' => [ubicacion('Centro')->uuid]])
        ->assertOk()->assertJsonPath('data.nombre', 'Nombre Nuevo')->assertJsonPath('data.sucursales.0.nombre', 'Centro');

    $registro = RegistroActividad::query()->where('accion', 'identidad.persona_editada')->sole();
    expect($registro->detalle['antes']['nombre'])->toBe('Nombre Viejo')
        ->and($registro->detalle['despues']['nombre'])->toBe('Nombre Nuevo');
});

it('nunca deja el sistema sin administrador general', function (): void {
    $admin = actingAsRolInicial('Administrador');
    $otro = usuarioConRolInicial('Administrador');

    $this->patchJson("/api/v1/identidad/usuarios/{$otro->uuid}", ['activo' => false])->assertOk();
    $this->putJson("/api/v1/identidad/usuarios/{$admin->uuid}/roles", ['roles' => [rolUuid('Vendedor')]])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'sin_administrador_general');
    $this->patchJson("/api/v1/identidad/usuarios/{$admin->uuid}", ['activo' => false])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'sin_administrador_general');
});

it('los permisos protegidos y el de administrador general solo los da el administrador general', function (): void {
    actingAsWithPermissions(['identidad.usuarios']);
    $persona = usuarioConRolInicial('Administración');

    $this->putJson("/api/v1/identidad/usuarios/{$persona->uuid}/ajustes/casos.marcar_complicado", ['efecto' => 'concede', 'motivo' => 'Transferencia'])
        ->assertForbidden();
    $this->putJson("/api/v1/identidad/usuarios/{$persona->uuid}/ajustes/identidad.administrar_todo", ['efecto' => 'concede', 'motivo' => 'Escalar'])
        ->assertForbidden();
    $this->putJson("/api/v1/identidad/usuarios/{$persona->uuid}/roles", ['roles' => [rolUuid('Supervisión y dirección')]])
        ->assertForbidden();

    actingAsRolInicial('Administrador');
    $this->putJson("/api/v1/identidad/usuarios/{$persona->uuid}/ajustes/casos.marcar_complicado", ['efecto' => 'concede', 'motivo' => 'Transferencia'])
        ->assertOk();
});

it('quien administra personas sin ser administrador general no se cambia a sí mismo ni toca al administrador general', function (): void {
    $yo = actingAsWithPermissions(['identidad.usuarios']);
    $general = usuarioConRolInicial('Administrador');

    $this->putJson("/api/v1/identidad/usuarios/{$yo->uuid}/ajustes/casos.crear", ['efecto' => 'concede', 'motivo' => 'Para mí'])->assertForbidden();
    $this->patchJson("/api/v1/identidad/usuarios/{$general->uuid}", ['activo' => false])->assertForbidden();
});

it('sin el casillero de usuarios ni un área a cargo no entra a la pantalla de usuarios', function (): void {
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/identidad/usuarios')->assertForbidden()->assertJsonPath('errors.acceso', 'sin_permiso');
    $this->postJson('/api/v1/identidad/usuarios', [])->assertForbidden();
});

it('lista quién tiene qué rol y en qué sucursal, con los números del costado', function (): void {
    actingAsRolInicial('Administrador');
    usuarioConRolInicial('Vendedor', ['name' => 'Baja de Prueba', 'activo' => false]);

    $this->getJson('/api/v1/identidad/usuarios?estado=sin_acceso')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre', 'Baja de Prueba')
        ->assertJsonPath('data.0.roles.0.nombre', 'Vendedor')->assertJsonPath('data.0.editable', true);

    $this->getJson('/api/v1/identidad/usuarios/resumen')
        ->assertOk()->assertJsonPath('data.sin_acceso', 1)->assertJsonPath('data.con_acceso', 1)->assertJsonPath('data.todas', 2);

    $this->getJson('/api/v1/identidad/usuarios/opciones')
        ->assertOk()->assertJsonPath('data.es_administrador_general', true)
        ->assertJsonPath('data.permisos', fn (array $p): bool => count($p) === Permiso::query()->where('obsoleto', false)->count());
});
