<?php

declare(strict_types=1);

namespace App\Modules\Ventas\Contracts;

use App\Shared\Parametros\ParametroDeclarado;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Parametros\TipoParametro;

/**
 * Valores de negocio configurables del módulo (modelo de datos §12), con su valor inicial.
 * null = a definir con el cliente (§8): el parámetro existe, la lectura avisa que falta cargarlo.
 * Lectura: `app(Parametros::class)->dias(VentasParametro::X)`. Dinero en centavos.
 */
enum VentasParametro: string implements ParametroDelModulo
{
    case SeniaUmbralPagoCompleto = 'ventas.senia.umbral_pago_completo';

    case ReservaDias = 'ventas.reserva.dias';

    case ReservaPausaSiEsperaHabilitacion = 'ventas.reserva.pausa_si_espera_habilitacion';

    case PrecioDiasDesactualizado = 'ventas.precio.dias_desactualizado';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::SeniaUmbralPagoCompleto => new ParametroDeclarado($this->value, TipoParametro::Dinero, 10000000, 'Importe desde el que la seña tiene que ser el pago completo'),
            self::ReservaDias => new ParametroDeclarado($this->value, TipoParametro::Dias, 15, 'Días que dura la reserva de una pieza señada'),
            self::ReservaPausaSiEsperaHabilitacion => new ParametroDeclarado($this->value, TipoParametro::Booleano, true, 'La reserva se pausa mientras la pieza espera la habilitación del trámite'),
            self::PrecioDiasDesactualizado => new ParametroDeclarado($this->value, TipoParametro::Dias, null, 'Días después de los cuales un precio se marca como desactualizado'),
        };
    }
}
