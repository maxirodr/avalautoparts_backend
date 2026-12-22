<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

use App\Shared\Borradores\BorradorDelModulo;

/** Las cargas largas de Predio que se guardan solas (ADR-006 §5). */
enum PredioBorrador: string implements BorradorDelModulo
{
    case Recepcion = 'recepcion';

    public function permiso(): PredioPermiso
    {
        return PredioPermiso::Recibir;
    }
}
