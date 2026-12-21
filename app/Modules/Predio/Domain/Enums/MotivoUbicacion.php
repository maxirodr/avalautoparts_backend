<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Enums;

/** Por qué el vehículo pasó a estar (o dejó de estar) en un lugar. `retiro` = salió del predio. */
enum MotivoUbicacion: string
{
    case Alta = 'alta';
    case Recepcion = 'recepcion';
    case Cambio = 'cambio';
    case Traslado = 'traslado';
    case ADesarme = 'a_desarme';
    case Particion = 'particion';
    case Retiro = 'retiro';
    case Importacion = 'importacion';
}
