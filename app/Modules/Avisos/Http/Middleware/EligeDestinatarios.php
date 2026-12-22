<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Middleware;

use App\Modules\Avisos\Contracts\AvisosPermiso;
use App\Modules\Avisos\Contracts\QuienEligeDestinatarios;
use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Shared\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `elige_destinatarios` — a quién le llega un tipo de aviso interno: lo elige quien tiene alguno de los
 * permisos que declaró ese tipo (`QuienEligeDestinatarios`). `elige_destinatarios:lectura` también deja
 * mirar a quien solo consulta los avisos.
 */
final readonly class EligeDestinatarios
{
    public const string ALIAS = 'elige_destinatarios';

    public const string LECTURA = self::ALIAS.':lectura';

    public function __construct(
        private QuienEligeDestinatarios $tipos,
        private PermisoResolver $permisos,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, ?string $modo = null): Response
    {
        $user = $request->user();

        if ($user === null) {
            return ApiResponse::error('No autenticado.', Response::HTTP_UNAUTHORIZED);
        }

        $tipo = (string) $request->route('tipo');
        if (! $this->tipos->existe($tipo)) {
            return ApiResponse::error('Ese aviso no existe.', Response::HTTP_NOT_FOUND);
        }

        $permisos = $this->tipos->permisos($tipo);
        if ($modo === 'lectura') {
            $permisos[] = AvisosPermiso::Consultar->value;
        }

        $userId = (int) $user->getAuthIdentifier();
        foreach ($permisos as $permiso) {
            if ($this->permisos->tiene($userId, $permiso)) {
                return $next($request);
            }
        }

        return ApiResponse::error('No tenés permiso para hacer esto.', Response::HTTP_FORBIDDEN, ['acceso' => 'sin_permiso']);
    }
}
