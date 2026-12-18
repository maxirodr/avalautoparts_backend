<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Enums;

/** Auto, camioneta o camión: define qué piezas del catálogo le corresponden (APC / C). */
enum TipoVehiculo: string
{
    case Auto = 'auto';
    case Camioneta = 'camioneta';
    case Camion = 'camion';
}
