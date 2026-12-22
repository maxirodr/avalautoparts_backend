<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Middleware;

use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Shared\Auth\Actor;
use App\Shared\Permisos\Permiso;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quién hizo cada cosa y cuándo (§5.2, ADR-004 §10): toda request que modifica, en una ruta protegida por un
 * permiso de la matriz, queda en el registro con su resultado (hecha, denegada o con error). Nunca el cuerpo.
 * Si la Action ya dejó su propia línea (con antes y después), no se duplica. Lo de la propia persona
 * (borradores que se guardan solos, marcar un aviso leído) no entra: no es una acción sobre el negocio.
 */
final readonly class RegistrarActividadDeLaRuta
{
    private const array MODIFICAN = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /** Middlewares propios que controlan un permiso del catálogo además de otra cosa: se registran con ese permiso. */
    private const array CONTROLAN = [PanelDePermisos::ALIAS => IdentidadPermiso::Roles->value];

    public function __construct(private RegistroDeActividad $actividad) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->actividad->empezarRequest();
        $response = $next($request);

        if (in_array($request->method(), self::MODIFICAN, true) && $request->user() !== null && ! $this->actividad->huboRegistro()) {
            $this->registrar($request, $response->getStatusCode());
        }

        return $response;
    }

    private function registrar(Request $request, int $status): void
    {
        $route = $request->route();
        $permisos = [];
        foreach (is_object($route) ? $route->gatherMiddleware() : [] as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, Permiso::MIDDLEWARE.':')) {
                $permisos = [...$permisos, ...explode(',', substr($middleware, strlen(Permiso::MIDDLEWARE) + 1))];
            } elseif (is_string($middleware) && isset(self::CONTROLAN[explode(':', $middleware)[0]])) {
                $permisos[] = self::CONTROLAN[explode(':', $middleware)[0]];
            }
        }

        $resultado = match (true) {
            $status >= 200 && $status < 300 => ResultadoActividad::Ok,
            $status === Response::HTTP_FORBIDDEN => ResultadoActividad::Denegado,
            $status >= 500 => ResultadoActividad::Error,
            default => null,
        };

        if ($permisos === [] || $resultado === null || ! is_object($route)) {
            return;
        }

        [$entidad, $uuid] = $this->entidad($route->parameters());
        $actor = Actor::desde($request);

        $this->actividad->registrar(
            (string) ($route->getName() ?? $route->uri()),
            $resultado,
            $actor->userId(),
            $actor->origen,
            $actor->sucursalId,
            $entidad,
            $uuid,
            ['permisos' => $permisos],
        );
    }

    /**
     * El primer parámetro de la ruta que es un registro con uuid (`casos/{caso}` → caso y su uuid).
     *
     * @param  array<string, mixed>  $parametros
     * @return array{0: string|null, 1: string|null}
     */
    private function entidad(array $parametros): array
    {
        foreach ($parametros as $nombre => $valor) {
            if ($valor instanceof Model && is_string($valor->getAttribute('uuid'))) {
                return [mb_substr($nombre, 0, 40), $valor->getAttribute('uuid')];
            }
        }

        return [null, null];
    }
}
