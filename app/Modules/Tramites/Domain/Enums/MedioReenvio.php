<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

/** Por dónde salió el reiterativo: lo mandó el sistema, o alguien por fuera y quedó anotado. */
enum MedioReenvio: string
{
    case Correo = 'correo';
    case PorFuera = 'por_fuera';
}
