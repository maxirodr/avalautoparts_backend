<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

use App\Shared\Parametros\ParametroDeclarado;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Parametros\TipoParametro;

/**
 * Valores de negocio configurables del módulo (modelo de datos §12), con su valor inicial.
 * null = a definir con el cliente (§8): el parámetro existe, la lectura avisa que falta cargarlo.
 * Lectura: `app(Parametros::class)->dias(TramitesParametro::X)`. Dinero en centavos.
 */
enum TramitesParametro: string implements ParametroDelModulo
{
    case PlazoFinTramiteDias = 'tramites.plazo_fin_tramite.dias';

    case Alarma365DiasAviso = 'tramites.alarma_365.dias_aviso';

    case ReiterativoDiasHabiles = 'tramites.reiterativo.dias_habiles';

    case BandejaEnCaminoMax = 'tramites.bandeja.en_camino.max';

    case ObleasMesesPromedioReposicion = 'tramites.obleas.meses_promedio_reposicion';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::PlazoFinTramiteDias => new ParametroDeclarado($this->value, TipoParametro::Dias, 365, 'Días desde el fin del trámite para vender las piezas'),
            self::Alarma365DiasAviso => new ParametroDeclarado($this->value, TipoParametro::Lista, [90, 30], 'Días antes del vencimiento en que se avisa (el primero también lo pasa a «por vencer»)'),
            self::ReiterativoDiasHabiles => new ParametroDeclarado($this->value, TipoParametro::DiasHabiles, 5, 'Días hábiles sin aprobación para avisar el reiterativo'),
            self::BandejaEnCaminoMax => new ParametroDeclarado($this->value, TipoParametro::Entero, 3, 'Cuántos trámites en camino alcanzan'),
            self::ObleasMesesPromedioReposicion => new ParametroDeclarado($this->value, TipoParametro::Entero, 3, 'Meses que se promedian para el nivel de reposición de obleas'),
        };
    }
}
