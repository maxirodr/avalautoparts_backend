<?php

declare(strict_types=1);

namespace App\Modules\Stock\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Salió un remito interno con su número (§6.4): queda listo para el libro de actas (§6.9). Después del commit. */
final readonly class RemitoInternoGenerado implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $remitoId,
        public string $remitoUuid,
        public int $numero,
    ) {}
}
