<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Data;

use Carbon\CarbonImmutable;

/** Lo que carga el receptor cuando el vehículo no figura (§6.2). El dominio puede faltar: llegó sin chapa. */
final readonly class VehiculoSinCaso
{
    public function __construct(
        public string $uuid,
        public string $sectorUuid,
        public ?string $dominio = null,
        public ?string $comentario = null,
        public ?CarbonImmutable $recibidaAt = null,
    ) {}
}
