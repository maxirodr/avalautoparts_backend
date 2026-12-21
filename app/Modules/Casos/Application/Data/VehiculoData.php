<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Data;

use App\Modules\Casos\Domain\Enums\TipoVehiculo;

final readonly class VehiculoData
{
    public function __construct(
        public ?string $dominio,
        public ?int $marcaId,
        public ?int $modeloId,
        public ?string $submodelo,
        public ?int $anio,
        public ?TipoVehiculo $tipoVehiculo,
        public ?int $combustibleId,
        public bool $tieneGnc,
        public ?int $colorId,
        public ?string $marcaMotor,
        public ?string $numeroMotor,
        public ?string $marcaChasis,
        public ?string $numeroChasis,
    ) {}
}
