<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Enums;

enum TipoUbicacion: string
{
    case Propia = 'propia';
    case DepositoTercero = 'deposito_tercero';
}
