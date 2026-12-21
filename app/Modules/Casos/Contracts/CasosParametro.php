<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

use App\Shared\Parametros\ParametroDeclarado;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Parametros\TipoParametro;

/**
 * Valores de negocio configurables del módulo (modelo de datos §12), con su valor inicial.
 * null = a definir con el cliente (§8): el parámetro existe, la lectura avisa que falta cargarlo.
 * Lectura: `app(Parametros::class)->dias(CasosParametro::X)`. Dinero en centavos.
 */
enum CasosParametro: string implements ParametroDelModulo
{
    case FotosOriginalDias = 'fotos.original_dias';

    case ReclamoFacturaDias = 'casos.reclamo_factura.dias';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::FotosOriginalDias => new ParametroDeclarado($this->value, TipoParametro::Dias, 30, 'Días que se guarda la foto original antes de quedarse solo con la 3×2'),
            self::ReclamoFacturaDias => new ParametroDeclarado($this->value, TipoParametro::Dias, null, 'Días sin factura del proveedor para reclamarla, y cada cuántos días se insiste', 'El reclamo está apagado: el sistema no le reclama facturas a nadie.'),
        };
    }
}
