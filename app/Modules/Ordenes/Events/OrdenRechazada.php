<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Events;

/** La orden no se pudo cumplir, con su motivo obligatorio. Si corrige el stock, el ajuste espera la aprobación de un superior. */
final readonly class OrdenRechazada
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
