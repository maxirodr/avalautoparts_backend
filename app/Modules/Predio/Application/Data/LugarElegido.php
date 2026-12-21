<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Data;

use App\Modules\Predio\Domain\Models\UbicacionVehiculo;

/** El lugar donde quedó el vehículo y, si el tope se pasó en una carga que no se frena, el aviso. */
final readonly class LugarElegido
{
    public function __construct(
        public UbicacionVehiculo $ubicacion,
        public bool $nueva,
        public ?string $avisoTope = null,
    ) {}
}
