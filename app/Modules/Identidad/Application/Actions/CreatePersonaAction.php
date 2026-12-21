<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Models\User;
use App\Modules\Identidad\Application\Data\NuevaPersonaData;
use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Application\Services\FichaDePersona;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Modules\Identidad\Infrastructure\Mail\RecuperarContrasenaMail;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Dar de alta a una persona (§5.1, C.11): correo obligatorio (recuperación y avisos, §4), uno o más roles.
 * Nadie elige la contraseña por ella: le llega un enlace por correo para elegirla (DH-23).
 * Un administrador de área solo da de alta gente de su área, con roles que administra (ADR-004 §5).
 */
final readonly class CreatePersonaAction
{
    public function __construct(
        private AdministracionDePersonas $administracion,
        private FichaDePersona $ficha,
        private RegistroDeActividad $actividad,
    ) {}

    public function execute(NuevaPersonaData $data, Actor $actor): User
    {
        $user = DB::transaction(function () use ($data, $actor): User {
            $alcance = $this->administracion->alcance($actor);
            $area = $this->ficha->area($data->areaUuid);

            if (! $alcance->alcanzaArea($area?->id)) {
                throw new AuthorizationException('Solo podés dar de alta personas de tu área.');
            }

            $roles = Rol::query()->whereIn('uuid', $data->rolUuids)->with('permisos')->get();
            if ($roles->count() !== count(array_unique($data->rolUuids))) {
                throw new ReglaDeNegocioException('rol_inexistente', 'Uno de los roles elegidos ya no existe. Recargá la pantalla.');
            }
            $roles->each(fn (Rol $rol) => $this->administracion->exigirRol($alcance, $rol));

            $sucursales = $this->ficha->sucursales($data->sucursalUuids);

            $user = new User;
            $user->forceFill([
                'name' => $data->nombre,
                'usuario' => $data->usuario,
                'email' => $data->email,
                'area_id' => $area?->id,
                'activo' => true,
                'password' => Str::random(64),
                'created_by' => $actor->userId(),
            ])->save();

            $user->roles()->sync($roles->mapWithKeys(fn (Rol $rol): array => [$rol->id => ['created_by' => $actor->userId()]])->all());
            $this->ficha->asignarSucursales($user->id, $sucursales);

            $this->actividad->registrar('identidad.persona_creada', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, 'persona', $user->uuid, [
                'despues' => $this->ficha->foto($user),
            ]);
            event(new PermisosCambiados('persona_creada'));

            return $user;
        });

        $token = Password::broker()->createToken($user);
        Mail::to($user->email)->queue(new RecuperarContrasenaMail($user->name, $user->email, $token, bienvenida: true));

        return $user;
    }
}
