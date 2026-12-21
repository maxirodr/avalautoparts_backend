<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

/** Lo mueven las Entregas 2 y 3 (orden, seña, venta). En la Entrega 1 toda pieza nace disponible. */
enum EstadoComercialPieza: string
{
    case Disponible = 'disponible';
    case Comprometida = 'comprometida';
    case Reservada = 'reservada';
    case Vendida = 'vendida';
}
