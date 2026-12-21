<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Un vendedor pidió que se finalice un trámite (§6.3): le avisa a administración. Async. */
final readonly class TramiteUrgentePedido implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $casoId,
        public string $tramiteUuid,
        public string $pedidoUuid,
        public int $actorId,
    ) {}
}
