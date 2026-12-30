<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Http\Controllers;

use App\Modules\Importacion\Application\Actions\ResolverVentaPendienteAction;
use App\Modules\Importacion\Application\Services\CruceDeVentasViejas;
use App\Modules\Importacion\Domain\Enums\EstadoVentaVieja;
use App\Modules\Importacion\Domain\Models\VentaSistemaViejo;
use App\Modules\Importacion\Http\Requests\ResolverVentaRequest;
use App\Modules\Stock\Contracts\PiezaDisponible;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Las ventas del sistema viejo que no se descontaron solas (E1-IMP-07 crit. 2): las que no cruzan con ninguna pieza o
 * cruzan con más de una. Se resuelven a mano eligiendo la pieza, o se descartan.
 */
final readonly class VentasPendientesController
{
    public function index(Request $request, CruceDeVentasViejas $cruce): JsonResponse
    {
        $pendientes = VentaSistemaViejo::query()
            ->where('estado', EstadoVentaVieja::Pendiente->value)
            ->orderBy('id')
            ->paginate(ApiResponse::perPage($request));

        $pendientes->setCollection($pendientes->getCollection()->map(fn (VentaSistemaViejo $venta): array => $this->venta($venta, $cruce)));

        return ApiResponse::paginated($pendientes);
    }

    public function resolver(ResolverVentaRequest $request, string $venta, ResolverVentaPendienteAction $resolver, CruceDeVentasViejas $cruce): JsonResponse
    {
        $resuelta = $resolver->execute(
            $venta,
            $request->boolean('descartar') ? null : $request->string('pieza')->toString(),
            Actor::desde($request),
        );

        return ApiResponse::success($this->venta($resuelta, $cruce), $resuelta->estado === EstadoVentaVieja::Descartada
            ? 'Venta descartada.'
            : 'Listo: la pieza se descontó del stock.');
    }

    /** @return array<string, mixed> */
    private function venta(VentaSistemaViejo $venta, CruceDeVentasViejas $cruce): array
    {
        return [
            'uuid' => $venta->uuid,
            'pieza' => $venta->pieza,
            'rp' => $venta->rp,
            'oblea' => $venta->oblea,
            'estado' => $venta->estado->value,
            'motivo' => $venta->motivo?->value,
            'motivo_texto' => $venta->motivo?->texto(),
            'desde' => $venta->created_at?->toIso8601String(),
            'candidatas' => $venta->estado === EstadoVentaVieja::Pendiente ? array_map(static fn (PiezaDisponible $p): array => [
                'uuid' => $p->uuid, 'rp' => $p->rp, 'estanteria' => $p->estanteria, 'disponible' => $p->estadoComercial === 'disponible',
            ], $cruce->candidatas($venta)) : [],
        ];
    }
}
