<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Events;

/** La pieza salió del vehículo (§6.5): Stock la saca del vehículo en la misma transacción, dejando la orden en su historia. */
final readonly class OrdenDesarmeCompletada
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
