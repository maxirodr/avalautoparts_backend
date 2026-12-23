<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

use App\Modules\Stock\Contracts\StockPermiso;
use App\Shared\Inicio\AccesoDeInicio;
use App\Shared\Inicio\InicioDelModulo;

/**
 * Las pantallas de Trámites en el inicio, con los mismos permisos que las dejan ver.
 * Ninguna es donde abre alguien: administración abre en Casos (DH-19).
 */
enum TramitesInicio: string implements InicioDelModulo
{
    case Tramites = 'tramites';

    case Obleas = 'obleas';

    case Catalogo = 'catalogo_de_piezas';

    case ObleasParaPegar = 'obleas_para_pegar';

    case PedirUrgente = 'pedir_urgente';

    public function acceso(): AccesoDeInicio
    {
        return match ($this) {
            self::Tramites => new AccesoDeInicio($this->value, 'Bajas en trámite', [
                TramitesPermiso::Gestionar, TramitesPermiso::Finalizar, TramitesPermiso::Importar, TramitesPermiso::Seguir, TramitesPermiso::Consultar,
            ], orden: 320),
            self::Obleas => new AccesoDeInicio($this->value, 'Stock de obleas', [
                TramitesPermiso::Obleas, TramitesPermiso::Seguir, TramitesPermiso::Consultar,
            ], orden: 330),
            self::Catalogo => new AccesoDeInicio($this->value, 'Catálogo de piezas', [TramitesPermiso::Catalogo, TramitesPermiso::Consultar], orden: 340),
            self::ObleasParaPegar => new AccesoDeInicio($this->value, 'Obleas para pegar', [StockPermiso::PegarOblea], orden: 420),
            self::PedirUrgente => new AccesoDeInicio($this->value, 'Pedir un trámite urgente', [TramitesPermiso::PedirUrgente], orden: 530),
        };
    }
}
