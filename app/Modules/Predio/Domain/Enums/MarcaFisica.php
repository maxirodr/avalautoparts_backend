<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Enums;

/** Lo que lleva pintado el vehículo en el predio (§6.2): el RP, o la patente si es de los que no tienen documentación. */
enum MarcaFisica: string
{
    case Rp = 'rp';
    case Patente = 'patente';
}
