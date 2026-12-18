<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Application\Data\NuevoRolData;
use App\Modules\Identidad\Application\Services\PermisosDelActor;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Permisos\TipoPermiso;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Crear, dividir o combinar roles (§5.1, §5.2): un rol nuevo, vacío o con la suma de los permisos de
 * los roles en los que se basa. Después se ajusta tildando en la grilla.
 */
final readonly class CreateRolAction
{
    public function __construct(
        private PermisosDelActor $actorPuede,
        private RegistroDeActividad $actividad,
    ) {}

    public function execute(NuevoRolData $data, Actor $actor): Rol
    {
        return DB::transaction(function () use ($data, $actor): Rol {
            $base = Rol::query()->whereIn('uuid', $data->basadoEn)->with('permisos')->get();

            if ($base->count() !== count(array_unique($data->basadoEn))) {
                throw new ReglaDeNegocioException('rol_inexistente', 'Uno de los roles elegidos ya no existe. Recargá el panel.');
            }

            $permisos = $base->flatMap(fn (Rol $rol) => $rol->permisos)
                ->unique('id')
                ->reject(fn (Permiso $p): bool => $p->obsoleto)
                ->reject(fn (Permiso $p): bool => $data->soloLectura && $p->tipo === TipoPermiso::Escritura)
                ->reject(fn (Permiso $p): bool => $data->externo && ($p->protegido || $p->esDeAdministracion()));

            if ($permisos->contains(fn (Permiso $p): bool => $p->protegido) && ! $this->actorPuede->puedeTocarProtegidos($actor)) {
                throw new AuthorizationException('Solo el administrador general copia permisos protegidos a un rol nuevo.');
            }

            $rol = Rol::query()->create([
                'nombre' => $data->nombre,
                'solo_lectura' => $data->soloLectura,
                'externo' => $data->externo,
                'fijo' => false,
                'activo' => true,
                'created_by' => $actor->userId(),
            ]);

            $rol->permisos()->sync($permisos->mapWithKeys(fn (Permiso $p): array => [$p->id => ['created_by' => $actor->userId()]])->all());

            $this->actividad->registrar('identidad.rol_creado', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, 'rol', $rol->uuid, [
                'rol' => $rol->nombre,
                'basado_en' => $base->pluck('nombre')->all(),
            ]);
            event(new PermisosCambiados('rol_creado'));

            return $rol;
        });
    }
}
