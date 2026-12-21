<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** La pieza quedó identificada por su oblea, para siempre (§6.3). Reproyecta la pieza en el mostrador (ADR-008). */
final readonly class ObleaAsignada implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $piezaId,
        public ?int $casoId,
        public string $obleaUuid,
        public ?int $actorId,
    ) {}
}
