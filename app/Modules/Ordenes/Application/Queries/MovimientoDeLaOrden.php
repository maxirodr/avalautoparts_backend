<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Queries;

use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoPedidoMovimiento;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\PedidoMovimiento;
use App\Shared\Etiquetas\EtiquetasEstado;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/** El pedido a las grúas del que depende cada orden que espera el auto: así el vendedor sabe por qué no avanza (§6.5). */
final readonly class MovimientoDeLaOrden
{
    public function __construct(
        private DatosDePresentacion $datos,
        private EtiquetasEstado $etiquetas,
    ) {}

    /**
     * @param  EloquentCollection<int, OrdenDesarme>  $ordenes
     * @return array<int, array<string, mixed>> por id de orden; solo las que esperan el auto y tienen pedido abierto
     */
    public function de(EloquentCollection $ordenes): array
    {
        $esperan = $ordenes->filter(fn (OrdenDesarme $o): bool => $o->estado === EstadoOrden::EsperandoAuto);
        if ($esperan->isEmpty()) {
            return [];
        }

        $pedidos = PedidoMovimiento::query()->whereIn('caso_id', $esperan->pluck('caso_id')->unique()->values()->all())
            ->whereIn('estado', EstadoPedidoMovimiento::abiertos())->get()
            ->keyBy(fn (PedidoMovimiento $p): string => "{$p->caso_id}:{$p->area->value}:".($p->estructura_id ?? 0));
        $personas = $this->datos->personas($pedidos->pluck('responsable_id'));
        $porOrden = [];

        foreach ($esperan as $orden) {
            $pedido = $pedidos->get("{$orden->caso_id}:{$orden->area->value}:".($orden->estructura_id ?? 0));
            if ($pedido === null) {
                continue;
            }
            $porOrden[$orden->id] = [
                'uuid' => $pedido->uuid,
                'estado' => $pedido->estado->value,
                'estado_etiqueta' => $this->etiquetas->de($pedido->estado)['etiqueta'],
                'responsable' => $pedido->responsable_id === null ? null : ($personas[$pedido->responsable_id] ?? null),
                'pedido_at' => $pedido->created_at->toIso8601String(),
                'tomado_at' => $pedido->tomado_at?->toIso8601String(),
            ];
        }

        return $porOrden;
    }
}
