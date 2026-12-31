<?php

declare(strict_types=1);

namespace App\Modules\Stock\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Alguien dejó dicho que una pieza no está donde el sistema dice, o no llegó con su remito (§6.4). Queda en el control
 * de faltantes para que supervisión la resuelva. Después del commit.
 */
final readonly class FaltanteRegistrado implements ShouldDispatchAfterCommit
{
    public function __construct(
        public string $faltanteUuid,
        public string $piezaUuid,
        public ?int $casoId,
        public string $origen,
    ) {}
}
