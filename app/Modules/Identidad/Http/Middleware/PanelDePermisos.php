<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Middleware;

use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Shared\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `panel_de_permisos` — el panel de permisos (C.11): lo abre quien tiene el casillero de roles y también el
 * administrador de un área (ADR-004 §5), que solo ve y cambia lo de sus áreas. `panel_de_permisos:lectura`
 * también deja mirar a quien solo consulta. Qué rol y qué casillero puede tocar cada uno lo decide su alcance.
 */
final readonly class PanelDePermisos
{
    public const string ALIAS = 'panel_de_permisos';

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
        if (! ($alcance->abreLaMatriz() || ($modo === 'lectura' && $alcance->consulta))) {
            return ApiResponse::error('No tenés permiso para hacer esto.', Response::HTTP_FORBIDDEN, ['acceso' => RequierePermiso::SIN_PERMISO]);
        }

        return $next($request);
    }
}
