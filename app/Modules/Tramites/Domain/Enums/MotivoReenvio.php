<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

/** Por qué se vuelve a mandar la planilla (§6.3): el sistema detectó que no avanza, o lo decidió una persona. */
enum MotivoReenvio: string
{
    case SinAvanzar = 'sin_avanzar';
    case Manual = 'manual';
}
