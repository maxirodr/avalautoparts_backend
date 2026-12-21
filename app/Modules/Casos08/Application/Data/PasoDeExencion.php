<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Data;

use App\Modules\Casos08\Domain\Enums\EstadoExencion;
use Carbon\CarbonImmutable;

final readonly class PasoDeExencion
{
    public function __construct(
        public EstadoExencion $paso,
        public CarbonImmutable $fecha,
        public ?string $numeroTramite,
        public ?CarbonImmutable $fechaEstimada,
        public ?string $expediente,
    ) {}
}
