<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Data;

use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\ValueObjects\ValorDelDolar;
use Carbon\CarbonImmutable;

/** El costo de la unidad, en pesos o en dólares (centavos). `$cotizacionManual`: cargada a mano, queda marcada. */
final readonly class CostoData
{
    public function __construct(
        public ?int $costo,
        public ?int $costoUsd,
        public ?CarbonImmutable $fechaPago,
        public EstadoPago $estadoPago,
        public ?ValorDelDolar $cotizacionManual,
    ) {}
}
