<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

use App\Shared\Parametros\ParametroDeclarado;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Parametros\TipoParametro;

/**
 * Valores de negocio configurables del módulo (modelo de datos §12), con su valor inicial.
 * null = a definir con el cliente (§8): el parámetro existe, la lectura avisa que falta cargarlo.
 * Lectura: `app(Parametros::class)->dias(PredioParametro::X)`. Dinero en centavos.
 */
enum PredioParametro: string implements ParametroDelModulo
{
    case SectorTopeInicial = 'predio.sector.tope_inicial';

    case ZonaTopeInicial = 'predio.zona.tope_inicial';

    case TiposConPatentePintada = 'predio.marca_fisica.tipos_con_patente';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::SectorTopeInicial => new ParametroDeclarado($this->value, TipoParametro::Entero, null, 'Tope con el que nace un sector nuevo'),
            self::ZonaTopeInicial => new ParametroDeclarado($this->value, TipoParametro::Entero, null, 'Tope con el que nace una zona nueva'),
            self::TiposConPatentePintada => new ParametroDeclarado($this->value, TipoParametro::Lista, ['baja_04c', 'baja_04cam'], 'Tipos de caso cuyo vehículo lleva pintada la patente en lugar del RP, por no tener documentación'),
        };
    }
}
