<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Ordenes\Domain\Enums\EstadoPedidoMovimiento;
use App\Modules\Ordenes\Domain\Models\PedidoMovimiento;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * «Tomar pedido» (H-LOG-12): quien mueve los vehículos se hace responsable de llevarlo. Tomarlo dos veces devuelve el
 * mismo. «Dejar en destino» es el cambio de ubicación de Predio: cuando el vehículo queda donde se desarma, el pedido
 * se cumple solo y las órdenes salen.
 */
final readonly class TomarPedidoMovimientoAction
{
    public function execute(PedidoMovimiento $pedido, Actor $actor): PedidoMovimiento
    {
        return DB::transaction(function () use ($pedido, $actor): PedidoMovimiento {
            $pedido = PedidoMovimiento::query()->whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if ($pedido->estado === EstadoPedidoMovimiento::Tomado && $pedido->responsable_id === $actor->userId()) {
                return $pedido;
            }

            match (true) {
                $pedido->estado === EstadoPedidoMovimiento::Tomado => throw new ReglaDeNegocioException('pedido_ya_tomado', 'Ese pedido ya lo tomó otra persona.'),
                ! $pedido->estado->abierto() => throw new ReglaDeNegocioException('pedido_cerrado', 'Ese pedido ya está cerrado.'),
                default => null,
            };

            $pedido->forceFill([
                'estado' => EstadoPedidoMovimiento::Tomado,
                'responsable_id' => $actor->userId(),
                'tomado_at' => CarbonImmutable::now(),
            ])->save();

            return $pedido;
        });
    }
}
