<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Enums;

enum ResultadoActividad: string
{
    case Ok = 'ok';
    case Denegado = 'denegado';
    case Error = 'error';
}
