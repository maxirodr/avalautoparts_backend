<?php

declare(strict_types=1);

namespace App\Modules\Casos\Events;

use Carbon\CarbonImmutable;

/**
 * El vehículo llegó al destino de un tramo (§6.1). **Sync**. La llegada al predio la confirma la recepción, que es la
 * que registra "Llegó al predio" y avisa.
 */
final readonly class TramoTerminado
{
    public function __construct(
        public int $casoId,
        public string $casoUuid,
        public string $tramoUuid,
        public string $ubicacionUuid,
        public CarbonImmutable $llegadaAt,
        public ?int $actorId,
    ) {}
}
