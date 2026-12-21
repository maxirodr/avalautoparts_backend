<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

use DateTimeImmutable;

/**
 * Dónde está parado hoy un vehículo (§6.2, §6.4): ubicación, zona y sector, y desde cuándo.
 * `etiqueta` viene lista para mostrar ("La Loma · C-3"). Sin zona ni sector si viaja o está en un depósito de terceros.
 */
final readonly class UbicacionActual
{
    public function __construct(
        public int $casoId,
        public string $situacion,
        public ?int $ubicacionId,
        public ?string $ubicacionNombre,
        public ?int $zonaId,
        public ?string $zonaLetra,
        public ?int $sectorId,
        public ?string $sectorEtiqueta,
        public bool $esProvisoria,
        public DateTimeImmutable $desde,
        public string $etiqueta,
    ) {}
}
