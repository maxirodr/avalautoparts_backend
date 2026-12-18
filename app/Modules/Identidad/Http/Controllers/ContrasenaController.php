<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Controllers;

use App\Modules\Identidad\Application\Actions\ResetPasswordAction;
use App\Modules\Identidad\Http\Requests\OlvideContrasenaRequest;
use App\Modules\Identidad\Http\Requests\RestablecerContrasenaRequest;
use App\Shared\Auth\Origen;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/** Recuperar la contraseña, solo por correo y sin intervención de nadie (§4, C.0). */
final readonly class ContrasenaController
{
    private const string MENSAJE_ENVIADO = 'Si el correo es de una persona del sistema, le llegó un enlace para elegir una contraseña nueva.';

    public function __construct(private ResetPasswordAction $reset) {}

    public function olvido(OlvideContrasenaRequest $request): JsonResponse
    {
        $email = mb_strtolower(trim($request->string('email')->toString()));
        $claveCorreo = 'recuperacion:'.sha1($email);
        $claveIp = 'recuperacion-ip:'.$request->ip();
        $ventana = (int) config('security.recuperacion.ventana_segundos');

        if (RateLimiter::tooManyAttempts($claveCorreo, (int) config('security.recuperacion.max_por_correo'))
            || RateLimiter::tooManyAttempts($claveIp, (int) config('security.recuperacion.max_por_ip'))) {
            return ApiResponse::error('Demasiados pedidos. Esperá un rato antes de pedir otro enlace.', Response::HTTP_TOO_MANY_REQUESTS);
        }

        RateLimiter::hit($claveCorreo, $ventana);
        RateLimiter::hit($claveIp, $ventana);

        $this->reset->solicitar($email, Origen::desde($request));

        return ApiResponse::success(null, self::MENSAJE_ENVIADO);
    }

    public function restablecer(RestablecerContrasenaRequest $request): JsonResponse
    {
        $this->reset->restablecer(
            $request->string('email')->toString(),
            $request->string('token')->toString(),
            $request->string('password')->toString(),
            Origen::desde($request),
        );

        return ApiResponse::success(null, 'Listo: ya podés entrar con tu contraseña nueva.');
    }
}
