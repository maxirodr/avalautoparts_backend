<?php

declare(strict_types=1);

namespace App\Modules\Predio\Events;

/**
 * Administración completó el caso de un vehículo que se había recibido "por identificar" (§6.2): ya tiene RP.
 * **Sync**: Stock carga ahora las piezas que en la recepción no se podían proponer.
 */
final readonly class VehiculoIdentificado
{
    public function __construct(
        public int $casoId,
        public string $recepcionUuid,
        public ?int $actorId,
    ) {}
}
