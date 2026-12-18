<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Contracts;

use App\Shared\Parametros\ParametroDeclarado;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Parametros\TipoParametro;

/**
 * Valores de negocio configurables del módulo (modelo de datos §12), con su valor inicial.
 * null = a definir con el cliente (§8): el parámetro existe, la lectura avisa que falta cargarlo.
 * Lectura: `app(Parametros::class)->dias(OrdenesParametro::X)`. Dinero en centavos.
 */
enum OrdenesParametro: string implements ParametroDelModulo
{
    case ClienteEsperandoLimitePorVendedor = 'ordenes.cliente_esperando.limite_por_vendedor';

    case DemoraMinutosAviso = 'ordenes.demora.minutos_aviso';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::ClienteEsperandoLimitePorVendedor => new ParametroDeclarado($this->value, TipoParametro::Entero, null, 'Órdenes con cliente esperando que puede tener abiertas cada vendedor'),
            self::DemoraMinutosAviso => new ParametroDeclarado($this->value, TipoParametro::Entero, null, 'Minutos de demora de una orden para avisar'),
        };
    }
}
