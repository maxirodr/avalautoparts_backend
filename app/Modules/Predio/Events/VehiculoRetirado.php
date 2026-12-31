<?php

declare(strict_types=1);

namespace App\Modules\Predio\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** El vehículo (o una parte del partido) salió del predio y su lugar quedó libre (§6.1, §6.4). */
final readonly class VehiculoRetirado implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $casoId,
        public ?int $estructuraId,
        public ?int $actorId,
    ) {}
}
