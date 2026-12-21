<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Enums;

/** En el 04C, según la compañía, el vehículo llega sin costo o con costo (§6.1): se configura por compañía. */
enum Costo04c: string
{
    case SinCosto = 'sin_costo';
    case ConCosto = 'con_costo';
}
