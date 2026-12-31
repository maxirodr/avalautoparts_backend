<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Events;

/** Una orden espera un vehículo que está donde no se hace ese desarme: se le pidió al equipo de grúas que lo lleve (§6.5). */
final readonly class PedidoMovimientoGenerado
{
    public function __construct(
        public int $pedidoId,
        public string $pedidoUuid,
        public int $casoId,
        public string $area,
        public ?int $actorId,
    ) {}
}
