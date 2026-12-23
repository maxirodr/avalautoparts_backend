<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

use App\Shared\Inicio\AccesoDeInicio;
use App\Shared\Inicio\InicioDelModulo;

/** Las pantallas de Predio en el inicio: el receptor abre en la recepción y quien planifica, en la ocupación. */
enum PredioInicio: string implements InicioDelModulo
{
    case Recepcion = 'recepcion';

    case Ocupacion = 'ocupacion';

    public function acceso(): AccesoDeInicio
    {
        return match ($this) {
            self::Recepcion => new AccesoDeInicio($this->value, 'Recepción', [PredioPermiso::Recibir], orden: 100, abre: 100),
            self::Ocupacion => new AccesoDeInicio($this->value, 'Ocupación del predio', [PredioPermiso::Planificar], orden: 200, abre: 200),
        };
    }
}
