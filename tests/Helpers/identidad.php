<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Predio\Domain\Models\Ubicacion;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

/*
| Helpers de permisos para los tests (plan de pruebas §2.2): los permisos salen de la matriz,
| nunca de un nombre de rol escrito en el test.
*/

const ORIGEN_SPA = 'http://localhost:5173';

/** Siembra lo que corre en todo entorno: ubicaciones, catálogo, parámetros y la matriz inicial. */
function sembrarBase(): void
{
    test()->seed(DatabaseSeeder::class);
}

/**
 * Persona con exactamente estos permisos (por un rol armado para el test).
 *
 * @param  list<string>  $permisos
 */
function usuarioConPermisos(array $permisos, array $atributos = []): User
{
    $rol = Rol::query()->create(['nombre' => 'Rol de prueba '.Str::random(8), 'activo' => true]);
    $rol->permisos()->sync(Permiso::query()->whereIn('clave', $permisos)->pluck('id')->all());

    expect($rol->permisos()->count())->toBe(count($permisos), 'Algún permiso del test no está en el catálogo sembrado.');

    $user = User::factory()->create($atributos);
    $user->roles()->attach($rol->id);

    return $user;
}

/** @param  list<string>  $permisos */
function actingAsWithPermissions(array $permisos): User
{
    $user = usuarioConPermisos($permisos);
    test()->actingAs($user);

    return $user;
}

/** Persona con un rol de la matriz de arranque sembrada. */
function usuarioConRolInicial(string $rol, array $atributos = []): User
{
    $user = User::factory()->create($atributos);
    $user->roles()->attach(Rol::query()->where('nombre', $rol)->firstOrFail()->id);

    return $user;
}

function actingAsRolInicial(string $rol): User
{
    $user = usuarioConRolInicial($rol);
    test()->actingAs($user);

    return $user;
}

function ubicacion(string $nombre): Ubicacion
{
    return Ubicacion::query()->where('nombre', $nombre)->firstOrFail();
}
