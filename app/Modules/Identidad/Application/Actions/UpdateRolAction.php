<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Application\Services\AdministradorGeneralVigente;
use App\Modules\Identidad\Application\Services\PermisosDelActor;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/** Renombrar, activar / desactivar y marcar como fijo un rol (§5.2 "algunos pueden quedar fijos"). */
final readonly class UpdateRolAction
{
    public function __construct(
        private PermisosDelActor $actorPuede,
        private AdministracionDePersonas $administracion,
        private AdministradorGeneralVigente $administradorGeneral,
        private RegistroDeActividad $actividad,
    ) {}

    public function execute(string $rolUuid, ?string $nombre, ?bool $fijo, ?bool $activo, Actor $actor): Rol
    {
        return DB::transaction(function () use ($rolUuid, $nombre, $fijo, $activo, $actor): Rol {
            $rol = Rol::query()->where('uuid', $rolUuid)->lockForUpdate()->firstOrFail();
            $alcance = $this->administracion->alcance($actor);
            // Un rol de otra área responde igual que uno que no existe (seguridad.md §3).
            if (! $alcance->veRol($rol->area_id)) {
                throw (new ModelNotFoundException)->setModel(Rol::class);
            }
            if (! $alcance->editaRol($rol->id, $rol->area_id, $rol->fijo)) {
                throw new AuthorizationException("No podés cambiar «{$rol->nombre}».");
            }
            $antes = ['nombre' => $rol->nombre, 'fijo' => $rol->fijo, 'activo' => $rol->activo];

            if ($nombre !== null && $nombre !== $rol->nombre && $rol->fijo) {
                throw new ReglaDeNegocioException('rol_fijo', "«{$rol->nombre}» es un rol fijo: no se puede renombrar.");
            }

            if ($fijo !== null && $fijo !== $rol->fijo && ! $this->actorPuede->esAdministradorGeneral($actor)) {
                throw new AuthorizationException('Solo el administrador general marca o desmarca un rol fijo.');
            }

            if ($activo === false && $rol->fijo) {
                throw new ReglaDeNegocioException('rol_fijo', "«{$rol->nombre}» es un rol fijo: no se puede desactivar.");
            }

            $rol->fill(array_filter(['nombre' => $nombre, 'fijo' => $fijo, 'activo' => $activo], fn (mixed $v): bool => $v !== null));
            $rol->updated_by = $actor->userId();
            $rol->save();

            $this->administradorGeneral->verificar();
            $this->actividad->registrar('identidad.rol_editado', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, 'rol', $rol->uuid, [
                'antes' => $antes,
                'despues' => ['nombre' => $rol->nombre, 'fijo' => $rol->fijo, 'activo' => $rol->activo],
            ]);
            event(new PermisosCambiados('rol_editado'));

            return $rol;
        });
    }
}
