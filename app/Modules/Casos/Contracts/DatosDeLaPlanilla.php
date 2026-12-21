<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Lo que trae la planilla del ente sobre la baja y el vehículo (§6.3), tal como está impreso. */
final readonly class DatosDeLaPlanilla
{
    public function __construct(
        public ?string $certificadoBaja = null,
        public ?string $numeroControl = null,
        public ?string $numeroTramite = null,
        public ?string $anio = null,
        public ?string $marcaMotor = null,
        public ?string $numeroMotor = null,
        public ?string $marcaChasis = null,
        public ?string $numeroChasis = null,
    ) {}
}
