<?php

declare(strict_types=1);

namespace App\Modules\Casos\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** El caso cambió de estado (por identificar → activo → histórico, o anulado). Async, después del commit. */
final readonly class CasoEstadoCambiado implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $casoId,
        public string $casoUuid,
        public ?string $estadoDesde,
        public string $estadoHacia,
        public ?int $actorId,
    ) {}
}
