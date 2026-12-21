<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Rechazo formal del ente (§6.3). El caso sigue a la vista y el trámite se rehace. Después del commit. */
final readonly class TramiteRechazado implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $casoId,
        public string $tramiteUuid,
        public ?int $actorId,
    ) {}
}
