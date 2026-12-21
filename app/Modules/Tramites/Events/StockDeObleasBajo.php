<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Events;

/** Quedan menos obleas que el nivel de reposición calculado (§6.3). `semana` identifica el aviso: uno por semana. */
final readonly class StockDeObleasBajo
{
    public function __construct(
        public int $disponibles,
        public int $nivel,
        public string $semana,
    ) {}
}
