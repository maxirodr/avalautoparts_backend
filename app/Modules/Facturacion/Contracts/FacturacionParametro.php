<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Contracts;

use App\Shared\Parametros\ParametroDeclarado;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Parametros\TipoParametro;

/**
 * Valores de negocio configurables del módulo (modelo de datos §12), con su valor inicial.
 * null = a definir con el cliente (§8): el parámetro existe, la lectura avisa que falta cargarlo.
 * Lectura: `app(Parametros::class)->dias(FacturacionParametro::X)`. Dinero en centavos.
 */
enum FacturacionParametro: string implements ParametroDelModulo
{
    case MediosDocumentados = 'facturacion.medios_documentados';

    case ArcaPendienteMinutosAviso = 'arca.pendiente.minutos_aviso';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::MediosDocumentados => new ParametroDeclarado($this->value, TipoParametro::Lista, ['transferencia', 'tarjetas', 'cheques', 'mercado_pago'], 'Formas de pago que dejan documentado el cobro'),
            self::ArcaPendienteMinutosAviso => new ParametroDeclarado($this->value, TipoParametro::Entero, 15, 'Minutos de un comprobante pendiente en ARCA para avisar'),
        };
    }
}
