<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Middleware;

use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Shared\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `administra_personas` — la pantalla de Usuarios: la abre quien tiene el casillero de usuarios o el de
 * administrador general, y también el administrador de un área (§5.2), que no tiene casillero: lo nombra
 * el administrador general. Qué persona puede tocar cada uno lo decide su alcance en cada Action.
 */
final readonly class AdministraPersonas
{
    public const string ALIAS = 'administra_personas';

    /** `administra_personas:lectura`: también deja pasar a quien solo consulta. */
    public const string LECTURA = self::ALIAS.':lectura';

    public function __construct(private AdministracionDePersonas $administracion) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, ?string $modo = null): Response
    {
        $user = $request->user();

        if ($user === null) {
            return ApiResponse::error('No autenticado.', Response::HTTP_UNAUTHORIZED);
        }

        $alcance = $this->administracion->alcanceDe((int) $user->getAuthIdentifier());
        if (! ($modo === 'lectura' ? $alcance->vePersonas() : $alcance->administraPersonas())) {
            return ApiResponse::error('No tenés permiso para hacer esto.', Response::HTTP_FORBIDDEN, ['acceso' => RequierePermiso::SIN_PERMISO]);
        }

        return $next($request);
    }
}
