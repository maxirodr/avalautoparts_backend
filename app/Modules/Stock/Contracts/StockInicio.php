<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

use App\Shared\Inicio\AccesoDeInicio;
use App\Shared\Inicio\InicioDelModulo;

/** Las pantallas de Stock en el inicio: el vendedor y el buscador abren en la consulta. */
enum StockInicio: string implements InicioDelModulo
{
    case ConsultaDeStock = 'consulta_stock';

    case PiezasSugeridas = 'piezas_sugeridas';

    public function acceso(): AccesoDeInicio
    {
        return match ($this) {
            self::ConsultaDeStock => new AccesoDeInicio($this->value, 'Consulta de stock', [StockPermiso::Consultar], orden: 500, abre: 500),
            self::PiezasSugeridas => new AccesoDeInicio($this->value, 'Piezas sugeridas', [StockPermiso::ConfirmarPieza], orden: 510),
        };
    }
}
