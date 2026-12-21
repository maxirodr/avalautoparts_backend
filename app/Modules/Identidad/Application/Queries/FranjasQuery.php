<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Queries;

use App\Models\User;
use App\Modules\Identidad\Domain\HorarioDeAcceso;
use App\Modules\Identidad\Domain\Models\Rol;

/** El horario de cada perfil y las personas activas, para elegir a quién se le avisa el intento (§5.2). */
final class FranjasQuery
{
    /** @return array<string, mixed> */
    public function todas(): array
    {
        return [
            'roles' => array_values(Rol::query()->orderByDesc('fijo')->orderBy('id')->get()->map(fn (Rol $rol): array => [
                'uuid' => $rol->uuid,
                'nombre' => $rol->nombre,
                'activo' => $rol->activo,
                'franjas' => $rol->franja_acceso,
                'resumen' => HorarioDeAcceso::describir($rol->franja_acceso),
            ])->all()),
            'personas' => array_values(User::query()->where('activo', true)->orderBy('name')->get()
                ->map(fn (User $user): array => ['uuid' => $user->uuid, 'nombre' => $user->name])->all()),
        ];
    }
}
