<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Data;

use App\Modules\Casos\Domain\Enums\TipoHito;
use Carbon\CarbonImmutable;

final readonly class HitoData
{
    public function __construct(
        public TipoHito $tipo,
        public ?CarbonImmutable $ocurridoAt,
        public ?string $comentario,
    ) {}
}
