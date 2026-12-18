<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

/** Para qué tipo de vehículo se piden las piezas del catálogo (APC = los tres; C = solo camión). */
enum TipoVehiculo: string
{
    case Auto = 'auto';
    case Camioneta = 'camioneta';
    case Camion = 'camion';
}
