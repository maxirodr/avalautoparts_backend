<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

use App\Shared\Inicio\AccesoDeInicio;
use App\Shared\Inicio\InicioDelModulo;

/** Las pantallas de Casos en el inicio. Administración abre en casos; Depósito y logística, en logística (DH-19). */
enum CasosInicio: string implements InicioDelModulo
{
    case Casos = 'casos';

    case Logistica = 'logistica';

    public function acceso(): AccesoDeInicio
    {
        return match ($this) {
            self::Casos => new AccesoDeInicio($this->value, 'Casos', [CasosPermiso::Ver], orden: 300, abre: 300),
            self::Logistica => new AccesoDeInicio($this->value, 'Logística de vehículos', [CasosPermiso::Logistica], orden: 400, abre: 400),
        };
    }
}
