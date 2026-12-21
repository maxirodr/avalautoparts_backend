<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Enums;

enum OrigenFoto: string
{
    case Alta = 'alta';
    case Recepcion = 'recepcion';
    case Posterior = 'posterior';
}
