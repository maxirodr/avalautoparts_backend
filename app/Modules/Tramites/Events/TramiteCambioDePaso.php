<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** El trámite pasó a otro estado, cualquiera (§6.3): el mostrador muestra en qué paso va. Después del commit. */
final readonly class TramiteCambioDePaso implements ShouldDispatchAfterCommit
{
    public function __construct(public int $casoId) {}
}
