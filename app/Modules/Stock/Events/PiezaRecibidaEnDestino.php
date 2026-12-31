<?php

declare(strict_types=1);

namespace App\Modules\Stock\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Llegó a destino una pieza de un remito interno (§6.4). Órdenes lo escucha para avisarle al vendedor que la pidió que
 * llegó a su sucursal (§6.5). Después del commit.
 */
final readonly class PiezaRecibidaEnDestino implements ShouldDispatchAfterCommit
{
    public function __construct(
        public string $piezaUuid,
        public ?int $casoId,
        public int $ubicacionId,
        public string $remitoUuid,
    ) {}
}
