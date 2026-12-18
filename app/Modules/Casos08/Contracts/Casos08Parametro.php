<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Contracts;

use App\Shared\Parametros\ParametroDeclarado;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Parametros\TipoParametro;

/**
 * Valores de negocio configurables del módulo (modelo de datos §12), con su valor inicial.
 * null = a definir con el cliente (§8): el parámetro existe, la lectura avisa que falta cargarlo.
 * Lectura: `app(Parametros::class)->dias(Casos08Parametro::X)`. Dinero en centavos.
 */
enum Casos08Parametro: string implements ParametroDelModulo
{
    case EsperaDias = 'casos08.espera.dias';

    case DemoraAvalVentaDias = 'casos08.demora_aval_venta.dias';

    case DemoraVentaTransferenciaDias = 'casos08.demora_venta_transferencia.dias';

    case ExencionDias = 'casos08.exencion.dias';

    case CuotaPatenteAvisoDiasAntes = 'casos08.cuota_patente.aviso_dias_antes';

    case DenunciaVentaObligatoria = 'casos08.denuncia_venta.obligatoria';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::EsperaDias => new ParametroDeclarado($this->value, TipoParametro::Dias, null, 'Días de espera de un 08 antes de decidir'),
            self::DemoraAvalVentaDias => new ParametroDeclarado($this->value, TipoParametro::Dias, null, 'Días de demora entre la compra y la venta de un 08'),
            self::DemoraVentaTransferenciaDias => new ParametroDeclarado($this->value, TipoParametro::Dias, null, 'Días de demora entre la venta y la transferencia de un 08'),
            self::ExencionDias => new ParametroDeclarado($this->value, TipoParametro::Dias, 90, 'Días de la exención de patentes'),
            self::CuotaPatenteAvisoDiasAntes => new ParametroDeclarado($this->value, TipoParametro::Dias, null, 'Días antes del vencimiento de la cuota de patente para avisar'),
            self::DenunciaVentaObligatoria => new ParametroDeclarado($this->value, TipoParametro::Booleano, null, 'La denuncia de venta es obligatoria'),
        };
    }
}
