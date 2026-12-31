<?php

declare(strict_types=1);

use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use Illuminate\Support\Facades\DB;

/*
| §5.1 «Buscador: … toma o rechaza lo que le toca» (dudas.md DH-37). La matriz inicial solo corre en una base sin roles:
| a las que ya los tienen (staging) el casillero les llega por una migración de datos, que se puede correr mil veces.
*/

function migrarElRechazoDelBuscador(): void
{
    (require base_path('app/Modules/Identidad/Database/Migrations/2026_12_31_100000_let_roles_that_answer_and_take_orders_reject_them.php'))->up();
}

/** @return list<string> */
function rolesQueRechazan(): array
{
    return Rol::query()->whereHas('permisos', fn ($q) => $q->where('clave', 'ordenes.rechazar'))->orderBy('nombre')->pluck('nombre')->all();
}

beforeEach(function (): void {
    sembrarBase();
    // Como quedó staging con la Entrega 1: el Buscador responde y toma, pero no rechaza.
    $this->rechazar = Permiso::query()->where('clave', 'ordenes.rechazar')->sole();
    $this->buscador = Rol::query()->where('nombre', 'Buscador')->sole();
    $this->buscador->permisos()->detach($this->rechazar->id);
});

it('en una base que ya tiene roles, quien responde consultas y toma órdenes pasa a poder rechazarlas', function (): void {
    $persona = usuarioConRolInicial('Buscador');
    expect($persona->can('ordenes.rechazar'))->toBeFalse()->and(rolesQueRechazan())->toBe(['Predio']);

    migrarElRechazoDelBuscador();

    expect(rolesQueRechazan())->toBe(['Buscador', 'Predio'])
        ->and($persona->fresh()->can('ordenes.rechazar'))->toBeTrue();
});

it('correrla de nuevo no cambia nada ni duplica el casillero', function (): void {
    migrarElRechazoDelBuscador();
    $antes = DB::table('rol_permiso')->count();

    migrarElRechazoDelBuscador();

    expect(DB::table('rol_permiso')->count())->toBe($antes)
        ->and(DB::table('rol_permiso')->where(['rol_id' => $this->buscador->id, 'permiso_id' => $this->rechazar->id])->count())->toBe(1);
});

it('reconoce al rol por lo que hace y no por su nombre, y no se lo da a quien solo hace una de las dos cosas', function (): void {
    $this->buscador->forceFill(['nombre' => 'Buscador de Parque'])->save();
    $soloResponde = Rol::query()->create(['nombre' => 'Atiende consultas', 'activo' => true]);
    $soloResponde->permisos()->sync(Permiso::query()->where('clave', 'ordenes.responder_consulta')->pluck('id')->all());

    migrarElRechazoDelBuscador();

    expect(rolesQueRechazan())->toBe(['Buscador de Parque', 'Predio']);
});

it('en una base sin roles no hace nada: ahí la matriz inicial ya lo trae', function (): void {
    DB::table('rol_user')->delete();
    DB::table('rol_permiso')->delete();
    Rol::query()->delete();

    migrarElRechazoDelBuscador();

    expect(DB::table('rol_permiso')->count())->toBe(0);
});
