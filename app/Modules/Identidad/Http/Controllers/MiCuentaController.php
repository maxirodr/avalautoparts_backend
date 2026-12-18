<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Controllers;

use App\Modules\Identidad\Application\Actions\ChangePasswordAction;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Http\Requests\CambiarContrasenaRequest;
use App\Modules\Identidad\Http\Requests\CerrarOtrasSesionesRequest;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Mi cuenta (C.0): lo que cada persona puede cambiar de su propio acceso. */
final readonly class MiCuentaController
{
    public function cambiarContrasena(CambiarContrasenaRequest $request, ChangePasswordAction $change): JsonResponse
    {
        $actor = Actor::desde($request);
        $change->execute($request->string('actual')->toString(), $request->string('password')->toString(), $actor);
        $this->cerrarOtras($actor->userId(), $request->session()->getId());
        // La sesión actual sigue: se reemite con el hash nuevo para que AuthenticateSession no la corte.
        $this->guard()->login($actor->user);
        $request->session()->regenerate();

        return ApiResponse::success(null, 'Cambiaste tu contraseña. Se cerró la sesión en los otros equipos.');
    }

    public function cerrarOtrasSesiones(CerrarOtrasSesionesRequest $request, RegistroDeActividad $actividad): JsonResponse
    {
        $actor = Actor::desde($request);
        $password = $request->string('password')->toString();

        if (! Hash::check($password, $actor->user->password)) {
            throw new ReglaDeNegocioException('contrasena_actual_incorrecta', 'La contraseña no es correcta.');
        }

        $this->guard()->logoutOtherDevices($password);
        $this->cerrarOtras($actor->userId(), $request->session()->getId());
        $actividad->registrar('auth.cerrar_otras_sesiones', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId);

        return ApiResponse::success(null, 'Listo: se cerró tu sesión en los otros equipos.');
    }

    /** Con sesiones en base (local); en Redis lo resuelve AuthenticateSession por el hash de la contraseña. */
    private function cerrarOtras(int $userId, string $sesionActual): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table'))->where('user_id', $userId)->where('id', '!=', $sesionActual)->delete();
        }
    }

    private function guard(): SessionGuard
    {
        return Auth::guard('web');
    }
}
