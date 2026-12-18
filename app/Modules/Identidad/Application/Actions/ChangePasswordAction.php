<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\Hash;

/**
 * Mi cuenta → cambiar mi contraseña. Al cambiarla se cierran las otras sesiones (seguridad §1):
 * lo hace AuthenticateSession, que invalida toda sesión con el hash viejo.
 */
final readonly class ChangePasswordAction
{
    public function __construct(private RegistroDeActividad $actividad) {}

    public function execute(#[\SensitiveParameter] string $actual, #[\SensitiveParameter] string $nueva, Actor $actor): void
    {
        if (! Hash::check($actual, $actor->user->password)) {
            throw new ReglaDeNegocioException('contrasena_actual_incorrecta', 'La contraseña actual no es correcta.');
        }

        $actor->user->forceFill(['password' => $nueva])->save();
        $this->actividad->registrar('auth.contrasena_cambiada', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId);
    }
}
