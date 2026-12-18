<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Lectura;

/** Los tres grupos de la previsualización (ADR-009 §4). */
enum EstadoRenglon: string
{
    case Listo = 'listo';
    case ARevisar = 'a_revisar';
    case ConError = 'con_error';
}
