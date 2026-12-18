<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Modules\Identidad\Domain\Enums\EfectoAjuste;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Modules\Stock\Contracts\StockPermiso;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => sembrarBase());

function resolver(): PermisoResolver
{
    return app(PermisoResolver::class);
}

function ajustar(User $user, string $clave, EfectoAjuste $efecto, User $otorga): void
{
    DB::table('user_permiso_ajuste')->insert([
        'user_id' => $user->id,
        'permiso_id' => Permiso::query()->where('clave', $clave)->value('id'),
        'efecto' => $efecto->value,
        'motivo' => 'Prueba',
        'otorgado_por' => $otorga->id,
        'created_at' => now(),
    ]);
    event(new PermisosCambiados('test'));
}

it('suma los permisos de dos roles que se contradicen: lo que uno no permite y el otro sí, queda permitido', function (): void {
    $user = usuarioConRolInicial('Buscador');
    $user->roles()->attach(Rol::query()->where('nombre', 'Predio')->value('id'));
    event(new PermisosCambiados('test'));

    expect(resolver()->tiene($user->id, 'stock.consultar'))->toBeTrue()      // solo Buscador
        ->and(resolver()->tiene($user->id, 'predio.recibir'))->toBeTrue()   // solo Predio
        ->and(resolver()->tiene($user->id, 'ventas.crear'))->toBeFalse();    // ninguno
});

it('test_ajuste_personal_quitar_gana_sobre_el_rol', function (): void {
    $admin = usuarioConRolInicial('Administrador');
    $vendedor = usuarioConRolInicial('Vendedor');
    $otroVendedor = usuarioConRolInicial('Vendedor');

    ajustar($vendedor, 'stock.ver_precios', EfectoAjuste::Quita, $admin);

    expect(resolver()->tiene($vendedor->id, StockPermiso::VerPrecios))->toBeFalse()
        ->and(resolver()->tiene($otroVendedor->id, StockPermiso::VerPrecios))->toBeTrue();
});

it('suma un acceso puntual a una persona sin crear un rol', function (): void {
    $admin = usuarioConRolInicial('Administrador');
    $deposito = usuarioConRolInicial('Depósito y logística');

    ajustar($deposito, 'casos.mandar_desarmar', EfectoAjuste::Concede, $admin);

    expect(resolver()->tiene($deposito->id, 'casos.mandar_desarmar'))->toBeTrue();
});

it('un rol de solo lectura nunca aporta permisos de escritura aunque los tenga tildados', function (): void {
    $rol = Rol::query()->create(['nombre' => 'Lectura con error', 'solo_lectura' => true]);
    $rol->permisos()->sync(Permiso::query()->whereIn('clave', ['stock.consultar', 'stock.mover'])->pluck('id'));
    $user = User::factory()->create();
    $user->roles()->attach($rol->id);

    expect(resolver()->efectivos($user->id))->toBe(['stock.consultar']);
});

it('al colaborador externo se le quitan los protegidos y los de administración aunque otro rol se los dé', function (): void {
    $user = usuarioConRolInicial('Supervisión y dirección');
    $externo = Rol::query()->create(['nombre' => 'Externo activo', 'externo' => true]);
    $user->roles()->attach($externo->id);
    event(new PermisosCambiados('test'));

    expect(resolver()->tiene($user->id, 'casos.marcar_complicado'))->toBeFalse()
        ->and(resolver()->tiene($user->id, 'identidad.ver_actividad'))->toBeFalse()
        ->and(resolver()->tiene($user->id, 'panel.ver'))->toBeTrue();
});

it('una persona desactivada o un rol desactivado no dan ningún permiso', function (): void {
    $inactiva = usuarioConRolInicial('Vendedor', ['activo' => false]);
    $user = usuarioConRolInicial('Vendedor');
    Rol::query()->where('nombre', 'Vendedor')->update(['activo' => false]);
    event(new PermisosCambiados('test'));

    expect(resolver()->efectivos($inactiva->id))->toBe([])
        ->and(resolver()->efectivos($user->id))->toBe([]);
});

it('un permiso obsoleto deja de otorgar', function (): void {
    $user = usuarioConRolInicial('Vendedor');
    Permiso::query()->where('clave', 'ventas.crear')->update(['obsoleto' => true]);
    event(new PermisosCambiados('test'));

    expect(resolver()->tiene($user->id, 'ventas.crear'))->toBeFalse();
});

it('responde a $user->can() con la matriz y deja pasar las habilidades de las Policies', function (): void {
    $user = usuarioConRolInicial('Vendedor');

    expect($user->can('ventas.crear'))->toBeTrue()
        ->and($user->can('casos.crear'))->toBeFalse()
        ->and($user->can('ver'))->toBeFalse();
});
