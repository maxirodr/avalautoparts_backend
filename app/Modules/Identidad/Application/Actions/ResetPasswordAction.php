<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Models\User;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Shared\Auth\Origen;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Recuperación solo por correo (§4): pedir el enlace y elegir la contraseña nueva con el token.
 * Pedir el enlace responde igual exista o no el correo (no se enumeran usuarios, seguridad §1).
 */
final readonly class ResetPasswordAction
{
    public function __construct(private RegistroDeActividad $actividad) {}

    public function solicitar(string $email, Origen $origen): void
    {
        $user = User::query()->where('email', mb_strtolower(trim($email)))->where('activo', true)->first();

        if ($user === null) {
            return;
        }

        Password::broker()->sendResetLink(['email' => $user->email]);
        $this->actividad->registrar('auth.recuperacion_pedida', ResultadoActividad::Ok, $user->id, $origen);
    }

    public function restablecer(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password, Origen $origen): void
    {
        $estado = Password::broker()->reset(
            ['email' => mb_strtolower(trim($email)), 'token' => $token, 'password' => $password],
            function (User $user, string $password) use ($origen): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                // Al usarse, se cierran las otras sesiones (seguridad §1).
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $this->actividad->registrar('auth.contrasena_restablecida', ResultadoActividad::Ok, $user->id, $origen);
            },
        );

        if ($estado !== Password::PASSWORD_RESET) {
            throw new ReglaDeNegocioException('enlace_invalido', 'El enlace ya se usó o venció. Pedí uno nuevo.');
        }
    }
}
