<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Events;

/** La orden salió del mostrador hacia el predio (§6.5): Stock cuenta las abiertas del vehículo; Predio, si el auto está donde no se desarma, pide el movimiento. */
final readonly class OrdenDesarmePedida
{
    public function __construct(
        public int $ordenId,
        public string $ordenUuid,
        public int $casoId,
        public int $piezaId,
        public int $ubicacionId,
        public ?int $actorId,
    ) {}
}
