<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Ports;

use App\Modules\Casos\Domain\ValueObjects\ValorDelDolar;
use Carbon\CarbonImmutable;

/** La cotización del Banco Nación de un día (§6.1). Nunca inventa un valor. */
interface FuenteDeCotizacion
{
    /** null si para ese día no hay cotización publicada o si la fuente no responde. */
    public function delDia(CarbonImmutable $dia): ?ValorDelDolar;
}
