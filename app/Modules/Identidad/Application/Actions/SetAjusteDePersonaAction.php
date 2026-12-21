<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Models\User;
use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Application\Services\AdministradorGeneralVigente;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Modules\Identidad\Domain\Enums\EfectoAjuste;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\PermisoAjuste;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Sumar o quitar un acceso concreto a una persona sin crear un rol (§5.2), con su motivo.
 * Quitar gana sobre lo que le dan sus roles (DN-11). Sin efecto (null) se borra el ajuste y vuelve a regir el rol.
 */
final readonly class SetAjusteDePersonaAction
{
    public function __construct(
        private AdministracionDePersonas $administracion,
        private AdministradorGeneralVigente $administradorGeneral,
        private RegistroDeActividad $actividad,
    ) {}

    public function execute(string $userUuid, string $clave, ?EfectoAjuste $efecto, ?string $motivo, Actor $actor): void
    {
        DB::transaction(function () use ($userUuid, $clave, $efecto, $motivo, $actor): void {
            $user = User::query()->where('uuid', $userUuid)->lockForUpdate()->firstOrFail();
            $permiso = Permiso::query()->where('clave', $clave)->where('obsoleto', false)->first()
                ?? throw new ReglaDeNegocioException('permiso_inexistente', 'Ese permiso ya no existe. Recargá la pantalla.');

            $alcance = $this->administracion->alcance($actor);
            $this->administracion->exigirEditar($alcance, $user);
            $this->administracion->exigirPermiso($alcance, $permiso);

            $actual = PermisoAjuste::query()->where('user_id', $user->id)->where('permiso_id', $permiso->id)->first();
            $antes = $actual === null ? null : ['efecto' => $actual->efecto->value, 'motivo' => $actual->motivo];

            if ($efecto === null) {
                if ($actual === null) {
                    return;
                }
                PermisoAjuste::query()->where('user_id', $user->id)->where('permiso_id', $permiso->id)->delete();
            } else {
                PermisoAjuste::query()->updateOrInsert(
                    ['user_id' => $user->id, 'permiso_id' => $permiso->id],
                    ['efecto' => $efecto->value, 'motivo' => (string) $motivo, 'otorgado_por' => $actor->userId(), 'created_at' => now()],
                );
            }

            if ($permiso->clave === IdentidadPermiso::AdministrarTodo->value) {
                $this->administradorGeneral->verificar();
            }
            $this->actividad->registrar('identidad.ajuste_de_persona', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, 'persona', $user->uuid, [
                'persona' => $user->name,
                'permiso' => $permiso->descripcion,
                'antes' => $antes,
                'despues' => $efecto === null ? null : ['efecto' => $efecto->value, 'motivo' => $motivo],
            ]);
            event(new PermisosCambiados('ajuste_de_persona'));
        });
    }
}
