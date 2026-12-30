<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Contracts;

use App\Shared\Inicio\AccesoDeInicio;
use App\Shared\Inicio\InicioDelModulo;

/**
 * Las pantallas de Ordenes en el inicio (C.0): el buscador y el desarmador abren en su trabajo del día (DH-19);
 * el receptor sigue abriendo en la recepción, que va antes. El vendedor llega a sus consultas y a sus órdenes.
 */
enum OrdenesInicio: string implements InicioDelModulo
{
    case TrabajoDelDia = 'trabajo_del_dia';
    case Consultas = 'consultas_buscador';
    case Ordenes = 'ordenes_desarme';

    public function acceso(): AccesoDeInicio
    {
        return match ($this) {
            self::TrabajoDelDia => new AccesoDeInicio($this->value, 'Mi trabajo de hoy', [OrdenesPermiso::Trabajar, OrdenesPermiso::ResponderConsulta], orden: 150, abre: 150),
            self::Consultas => new AccesoDeInicio($this->value, 'Consultas al buscador', [OrdenesPermiso::Consultar], orden: 505),
            self::Ordenes => new AccesoDeInicio($this->value, 'Órdenes de desarme', [OrdenesPermiso::VerPropias, OrdenesPermiso::VerTodas], orden: 520),
        };
    }
}
