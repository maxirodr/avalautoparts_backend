<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Models\User;
use App\Modules\Identidad\Application\Data\CambiosDePersonaData;
use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Application\Services\AdministradorGeneralVigente;
use App\Modules\Identidad\Application\Services\FichaDePersona;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Auth\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Editar los datos de una persona y darle o sacarle el acceso (C.11 "con acceso / sin acceso").
 * Desactivar nunca borra: la persona sigue en la historia, pierde todos sus permisos y se le cierran las sesiones.
 */
final readonly class UpdatePersonaAction
{
    public function __construct(
        private AdministracionDePersonas $administracion,
        private AdministradorGeneralVigente $administradorGeneral,
        private FichaDePersona $ficha,
        private RegistroDeActividad $actividad,
    ) {}

    public function execute(string $userUuid, CambiosDePersonaData $cambios, Actor $actor): User
    {
        return DB::transaction(function () use ($userUuid, $cambios, $actor): User {
            $user = User::query()->where('uuid', $userUuid)->lockForUpdate()->firstOrFail();
            $alcance = $this->administracion->alcance($actor);
            $this->administracion->exigirEditar($alcance, $user);
            $antes = $this->ficha->foto($user);
            $eraAdministradorGeneral = $this->administracion->esAdministradorGeneral($user->id);

            if ($cambios->cambiaArea) {
                $area = $this->ficha->area($cambios->areaUuid);
                if (! $alcance->alcanzaArea($area?->id)) {
                    throw new AuthorizationException('Solo podés pasar a la persona a un área que administrás.');
                }
                $user->area_id = $area?->id;
            }

            $user->fill(array_filter([
                'name' => $cambios->nombre,
                'usuario' => $cambios->usuario,
                'email' => $cambios->email,
                'activo' => $cambios->activo,
            ], fn (mixed $v): bool => $v !== null));
            $user->forceFill(['updated_by' => $actor->userId()])->save();

            if ($cambios->sucursalUuids !== null) {
                $this->ficha->asignarSucursales($user->id, $this->ficha->sucursales($cambios->sucursalUuids));
            }

            $despues = $this->ficha->foto($user->refresh());
            if ($antes === $despues) {
                return $user;
            }

            if ($antes['activo'] !== $despues['activo']) {
                if ($eraAdministradorGeneral) {
                    $this->administradorGeneral->verificar();
                }
                event(new PermisosCambiados('persona_activada'));
            }

            if ($despues['activo'] === false) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $accion = match (true) {
                $antes['activo'] && ! $despues['activo'] => 'identidad.persona_desactivada',
                ! $antes['activo'] && $despues['activo'] => 'identidad.persona_reactivada',
                default => 'identidad.persona_editada',
            };
            $this->actividad->registrar($accion, ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, 'persona', $user->uuid, [
                'antes' => $antes,
                'despues' => $despues,
            ]);

            return $user;
        });
    }
}
