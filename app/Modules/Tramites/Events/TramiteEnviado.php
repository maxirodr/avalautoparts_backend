<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** La planilla salió al ente (semáforo blanco, §6.3). Después del commit. */
final readonly class TramiteEnviado implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $casoId,
        public string $tramiteUuid,
        public ?int $actorId,
    ) {}
}
