<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

/** De dónde salió el registro de la pieza. `migracion` es la única que puede no tener caso (DM-06). */
enum OrigenPieza: string
{
    case Recepcion = 'recepcion';
    case PlanillaEnte = 'planilla_ente';
    case AltaManual = 'alta_manual';
    case Motor04cam = 'motor_04cam';
    case Migracion = 'migracion';
}
