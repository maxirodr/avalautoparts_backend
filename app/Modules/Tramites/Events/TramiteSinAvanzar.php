<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Pasó el plazo sin que se registre la aprobación (§6.3): se propone volver a mandar la planilla. Async. */
final readonly class TramiteSinAvanzar implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $casoId,
        public string $tramiteUuid,
        public string $reenvioUuid,
        public int $diasHabiles,
    ) {}
}
