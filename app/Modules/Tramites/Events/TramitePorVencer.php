<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Se acerca el vencimiento de los 365 días (§6.3). `vence` es la fecha; `umbralDias`, cuál de los avisos es. Async. */
final readonly class TramitePorVencer implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $casoId,
        public string $tramiteUuid,
        public string $vence,
        public int $umbralDias,
    ) {}
}
