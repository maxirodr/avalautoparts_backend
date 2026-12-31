<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

use App\Shared\Parametros\ParametroDeclarado;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Parametros\TipoParametro;

/**
 * Valores de negocio configurables del módulo (modelo de datos §12), con su valor inicial.
 * null = a definir con el cliente (§8): el parámetro existe, la lectura avisa que falta cargarlo.
 * Lectura: `app(Parametros::class)->dias(StockParametro::X)`. Dinero en centavos.
 */
enum StockParametro: string implements ParametroDelModulo
{
    case FotosPiezaMax = 'stock.fotos_pieza.max';

    case ObleaPerdidaPermiteEstanteria = 'stock.oblea_perdida.permite_estanteria';

    case FaltantesResumenDias = 'stock.faltantes.resumen_dias';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::FotosPiezaMax => new ParametroDeclarado($this->value, TipoParametro::Entero, 3, 'Fotos que puede llevar cada pieza'),
            self::FaltantesResumenDias => new ParametroDeclarado($this->value, TipoParametro::Entero, 30, 'Días que mira el resumen del control de faltantes'),
            self::ObleaPerdidaPermiteEstanteria => new ParametroDeclarado($this->value, TipoParametro::Booleano, false, 'Una pieza con la oblea perdida puede volver a la estantería'),
        };
    }
}
