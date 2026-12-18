<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** Borrar un rol: nunca uno fijo (no se borra por error, §5.2) ni uno que todavía tiene personas. */
final readonly class DeleteRolAction
{
    public function __construct(private RegistroDeActividad $actividad) {}

    public function execute(string $rolUuid, Actor $actor): void
    {
        DB::transaction(function () use ($rolUuid, $actor): void {
            $rol = Rol::query()->where('uuid', $rolUuid)->lockForUpdate()->firstOrFail();

            if ($rol->fijo) {
                throw new ReglaDeNegocioException('rol_fijo', "«{$rol->nombre}» es un rol fijo: no se puede borrar.");
            }

            if ($rol->usuarios()->exists()) {
                throw new ReglaDeNegocioException('rol_con_personas', "«{$rol->nombre}» todavía tiene personas asignadas: primero cambiales el rol.");
            }

            $this->actividad->registrar('identidad.rol_borrado', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, 'rol', $rol->uuid, [
                'rol' => $rol->nombre,
                'permisos' => $rol->permisos()->pluck('clave')->all(),
            ]);
            $rol->delete();
            event(new PermisosCambiados('rol_borrado'));
        });
    }
}
