<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * La sesión dura hasta el fin del turno, no indefinida (C.0 "recordado por turno", seguridad §1).
 * Vencido el turno, se cierra la sesión y la petición sigue como anónima (auth:sanctum responde 401).
 */
final readonly class CerrarSesionAlTerminarElTurno
{
    public const string SESION_TURNO_VENCE = 'identidad.turno_vence_at';

    public function __construct(private AuthManager $auth) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession()) {
            $venceAt = $request->session()->get(self::SESION_TURNO_VENCE);

            if (is_int($venceAt) && $venceAt <= now()->getTimestamp() && $this->auth->guard('web')->check()) {
                $this->auth->guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                // AuthenticateSession (dentro del stateful de Sanctum) ya resolvió al usuario en los guards de esta petición.
                $this->auth->forgetGuards();
            }
        }

        return $next($request);
    }
}
