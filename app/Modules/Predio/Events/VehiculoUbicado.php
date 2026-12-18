<?php

declare(strict_types=1);

namespace App\Modules\Predio\Events;

/**
 * El vehículo quedó en un lugar nuevo: al recibirlo, al cambiarlo de sector o al importarlo (§6.2).
 * `primeraVez` = no tenía ubicación anterior. Lo escuchan la proyección del mostrador (Stock) y Ordenes.
 */
final readonly class VehiculoUbicado
{
    public function __construct(
        public int $casoId,
        public string $ubicacionVehiculoUuid,
        public string $motivo,
        public bool $primeraVez,
        public ?int $actorId,
    ) {}
}
