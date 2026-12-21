<?php

declare(strict_types=1);

namespace App\Modules\Casos\Events;

use Carbon\CarbonImmutable;

/**
 * El vehículo salió de un lugar (§6.1). **Sync**: Predio libera su zona y su sector en la misma transacción; si el
 * lugar no se puede liberar, la salida no queda registrada.
 */
final readonly class TramoIniciado
{
    public function __construct(
        public int $casoId,
        public string $casoUuid,
        public string $tramoUuid,
        public string $origenUbicacionUuid,
        public string $destinoUbicacionUuid,
        public CarbonImmutable $salidaAt,
        public ?int $actorId,
    ) {}
}
