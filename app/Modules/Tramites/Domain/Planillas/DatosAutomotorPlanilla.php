<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas;

/** El bloque "datos del automotor" del IPV, tal como lo imprime el ente. */
final readonly class DatosAutomotorPlanilla
{
    public function __construct(
        public ?string $marca = null,
        public ?string $tipo = null,
        public ?string $modelo = null,
        public ?string $anio = null,
        public ?string $marcaMotor = null,
        public ?string $numeroMotor = null,
        public ?string $marcaChasis = null,
        public ?string $numeroChasis = null,
    ) {}
}
