<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Enums;

/** Dónde está parado el vehículo (§6.1, §6.2, modelo de datos §8). */
enum SituacionVehiculo: string
{
    case EnTransito = 'en_transito';
    case EnDepositoTercero = 'en_deposito_tercero';
    case EnPredio = 'en_predio';
    case EnDepositoAutopartes = 'en_deposito_autopartes';
}
