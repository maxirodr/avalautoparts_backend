<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Se perdió o dañó una oblea que ya era de una pieza (§6.3): la pieza queda solo para venta directa. Después del commit. */
final readonly class ObleaPerdida implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $piezaId,
        public string $obleaUuid,
        public ?int $actorId,
    ) {}
}
