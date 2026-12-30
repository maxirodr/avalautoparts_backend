<?php

declare(strict_types=1);

namespace App\Modules\Stock\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * La pieza cambió de lugar (§6.4): salió del vehículo, la recibió el depósito, quedó en una estantería, viajó con un
 * remito o se dio de baja. Reproyecta la pieza en el mostrador (ADR-008 §2). Después del commit.
 */
final readonly class PiezaMovida implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $piezaId,
        public ?int $casoId,
    ) {}
}
