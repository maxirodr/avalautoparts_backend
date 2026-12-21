<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Models\User;
use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Application\Services\AdministradorGeneralVigente;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Cambiar los roles de una persona con un clic (§5.2): llega el estado completo de sus roles.
 * Los permisos se suman entre roles; el cambio rige en la request siguiente (PermisosCambiados).
 */
final readonly class ChangeRolesDePersonaAction
{
    public function __construct(
        private AdministracionDePersonas $administracion,
        private AdministradorGeneralVigente $administradorGeneral,
        private RegistroDeActividad $actividad,
    ) {}

    /** @param  list<string>  $rolUuids */
    public function execute(string $userUuid, array $rolUuids, Actor $actor): User
    {
        return DB::transaction(function () use ($userUuid, $rolUuids, $actor): User {
            $user = User::query()->where('uuid', $userUuid)->lockForUpdate()->firstOrFail();
            $alcance = $this->administracion->alcance($actor);
            $this->administracion->exigirEditar($alcance, $user);

            $nuevos = Rol::query()->whereIn('uuid', $rolUuids)->with('permisos')->get()->keyBy('id');
            if ($nuevos->count() !== count(array_unique($rolUuids))) {
                throw new ReglaDeNegocioException('rol_inexistente', 'Uno de los roles elegidos ya no existe. Recargá la pantalla.');
            }

            $actuales = $user->roles()->with('permisos')->get()->keyBy('id');
            $agregados = $nuevos->diffKeys($actuales);
            $quitados = $actuales->diffKeys($nuevos);

            if ($agregados->isEmpty() && $quitados->isEmpty()) {
                return $user;
            }

            $agregados->merge($quitados)->each(fn (Rol $rol) => $this->administracion->exigirRol($alcance, $rol));

            $user->roles()->detach($quitados->keys()->all());
            $user->roles()->attach($agregados->mapWithKeys(fn (Rol $rol): array => [$rol->id => ['created_by' => $actor->userId()]])->all());

            if ($agregados->merge($quitados)->contains(fn (Rol $rol): bool => $rol->permisos->contains('clave', IdentidadPermiso::AdministrarTodo->value))) {
                $this->administradorGeneral->verificar();
            }
            $this->actividad->registrar('identidad.roles_de_persona', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, 'persona', $user->uuid, [
                'persona' => $user->name,
                'agregados' => $agregados->pluck('nombre')->sort()->values()->all(),
                'quitados' => $quitados->pluck('nombre')->sort()->values()->all(),
            ]);
            event(new PermisosCambiados('roles_de_persona'));

            return $user;
        });
    }
}
