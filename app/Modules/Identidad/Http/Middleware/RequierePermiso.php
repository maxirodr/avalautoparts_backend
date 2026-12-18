<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Middleware;

use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Shared\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `permiso:casos.crear` — la ruta exige ese permiso de la matriz (ADR-004 §8).
 * Con varias claves (`permiso:ordenes.ver_propias,ordenes.ver_todas`) alcanza con tener una.
 * Va después de `auth:sanctum`. El alcance del objeto (IDOR) lo resuelve la Policy en la Action.
 */
final readonly class RequierePermiso
{
    public const string SIN_PERMISO = 'sin_permiso';

    public function __construct(private PermisoResolver $permisos) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$claves): Response
    {
        $user = $request->user();

        if ($user === null) {
            return ApiResponse::error('No autenticado.', Response::HTTP_UNAUTHORIZED);
        }

        foreach ($claves as $clave) {
            if ($this->permisos->tiene((int) $user->getAuthIdentifier(), $clave)) {
                return $next($request);
            }
        }

        return ApiResponse::error(
            'No tenés permiso para hacer esto.',
            Response::HTTP_FORBIDDEN,
            ['acceso' => self::SIN_PERMISO],
        );
    }
}
