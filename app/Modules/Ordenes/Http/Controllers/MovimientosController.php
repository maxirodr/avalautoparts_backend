<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Http\Controllers;

use App\Modules\Ordenes\Application\Actions\TomarPedidoMovimientoAction;
use App\Modules\Ordenes\Application\Queries\PresentadorDeMovimientos;
use App\Modules\Ordenes\Domain\Enums\EstadoPedidoMovimiento;
use App\Modules\Ordenes\Domain\Models\PedidoMovimiento;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Los pedidos de movimiento a las grúas que generan las órdenes (§6.5, H-LOG-12): verlos y hacerse cargo. */
final readonly class MovimientosController
{
    public function __construct(private PresentadorDeMovimientos $presentador) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['estado' => ['nullable', 'in:abiertos,cerrados']]);
        $cerrados = $request->input('estado') === 'cerrados';

        $pagina = PedidoMovimiento::query()
            ->when($cerrados, fn ($q) => $q->whereNotIn('estado', EstadoPedidoMovimiento::abiertos())->orderByDesc('cerrado_at')->orderByDesc('id'))
            ->when(! $cerrados, fn ($q) => $q->whereIn('estado', EstadoPedidoMovimiento::abiertos())->orderBy('created_at')->orderBy('id'))
            ->paginate(ApiResponse::perPage($request));
        $pagina->setCollection(collect($this->presentador->pedidos(new EloquentCollection($pagina->items()), Actor::desde($request)->userId())));

        return ApiResponse::paginated($pagina);
    }

    public function tomar(Request $request, string $pedido, TomarPedidoMovimientoAction $tomar): JsonResponse
    {
        $actor = Actor::desde($request);
        $tomado = $tomar->execute(PedidoMovimiento::query()->where('uuid', $pedido)->firstOrFail(), $actor);

        return ApiResponse::success($this->presentador->pedidos(new EloquentCollection([$tomado]), $actor->userId())[0], 'El pedido es tuyo. Cuando dejes el vehículo en su lugar, las órdenes salen solas.');
    }
}
