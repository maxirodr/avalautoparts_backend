<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Events;

/** El pedido a las grúas se cerró: el vehículo llegó adonde se desarma (`cumplido`) o ya ninguna orden lo espera. */
final readonly class PedidoMovimientoCerrado
{
    public function __construct(
        public int $pedidoId,
        public string $pedidoUuid,
        public int $casoId,
        public bool $cumplido,
        public ?int $actorId,
    ) {}
}
