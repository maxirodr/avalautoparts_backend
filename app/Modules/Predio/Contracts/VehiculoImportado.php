<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

use DateTimeImmutable;

/** Una fila de la planilla de posiciones del predio (§10): dónde está hoy cada vehículo, por nombre. */
final readonly class VehiculoImportado
{
    public function __construct(
        public int $casoId,
        public string $ubicacionNombre,
        public string $zonaLetra,
        public int $sectorNumero,
        public ?DateTimeImmutable $desde = null,
    ) {}
}
