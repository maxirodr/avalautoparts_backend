<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

/** Lo que se busca en el mostrador (§6.4). Todo se combina; lo vacío no filtra. */
final readonly class FiltrosDelMostrador
{
    public function __construct(
        public ?int $piezaCatalogoId = null,
        public ?int $rp = null,
        public ?string $oblea = null,
        public ?string $codigoHistorico = null,
        public ?int $marcaId = null,
        public ?int $modeloId = null,
        public ?int $anio = null,
        public ?string $version = null,
        public ?string $combustible = null,
        public ?int $ubicacionId = null,
        public ?int $estanteriaId = null,
        public ?int $sectorId = null,
    ) {}
}
