<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Enums;

enum EstadoFila: string
{
    case Pendiente = 'pendiente';
    case Valida = 'valida';
    case Aplicada = 'aplicada';
    case Error = 'error';
    case Omitida = 'omitida';
}
