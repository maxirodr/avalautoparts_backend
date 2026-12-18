<?php

declare(strict_types=1);

namespace App\Modules\Posventa\Contracts;

use App\Shared\Parametros\ParametroDeclarado;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Parametros\TipoParametro;

/**
 * Valores de negocio configurables del módulo (modelo de datos §12), con su valor inicial.
 * null = a definir con el cliente (§8): el parámetro existe, la lectura avisa que falta cargarlo.
 * Lectura: `app(Parametros::class)->dias(PosventaParametro::X)`. Dinero en centavos.
 */
enum PosventaParametro: string implements ParametroDelModulo
{
    case GarantiaDiasMotorCaja = 'posventa.garantia.dias_motor_caja';

    case GarantiaDiasGeneral = 'posventa.garantia.dias_general';

    case DevolucionImporteRequiereSuperior = 'posventa.devolucion.importe_requiere_superior';

    case ReclamoImporteRevisionMandoMedio = 'posventa.reclamo.importe_revision_mando_medio';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::GarantiaDiasMotorCaja => new ParametroDeclarado($this->value, TipoParametro::Dias, 30, 'Días de garantía de motores y cajas'),
            self::GarantiaDiasGeneral => new ParametroDeclarado($this->value, TipoParametro::Dias, 15, 'Días de garantía del resto de las piezas'),
            self::DevolucionImporteRequiereSuperior => new ParametroDeclarado($this->value, TipoParametro::Dinero, null, 'Importe de devolución desde el que hace falta un superior'),
            self::ReclamoImporteRevisionMandoMedio => new ParametroDeclarado($this->value, TipoParametro::Dinero, null, 'Importe de reclamo desde el que lo revisa un mando medio'),
        };
    }
}
