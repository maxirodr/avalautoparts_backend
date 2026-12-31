<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Contracts;

use App\Shared\Parametros\ParametroDeclarado;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Parametros\TipoParametro;

/**
 * Valores de negocio configurables del módulo (modelo de datos §12), con su valor inicial.
 * Los de §8 arrancan con el valor anotado en docs/dudas.md y el cliente los cambia desde el panel.
 * Lectura: `app(Parametros::class)->entero(OrdenesParametro::X)`.
 */
enum OrdenesParametro: string implements ParametroDelModulo
{
    case ClienteEsperandoLimitePorVendedor = 'ordenes.cliente_esperando.limite_por_vendedor';

    case DemoraMinutosAviso = 'ordenes.demora.minutos_aviso';

    case PiezasDeInterior = 'ordenes.interior.piezas';

    case RechazoFotoObligatoria = 'ordenes.rechazo.foto_obligatoria';

    case RechazoRequiereTomar = 'ordenes.rechazo.requiere_tomar';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::ClienteEsperandoLimitePorVendedor => new ParametroDeclarado($this->value, TipoParametro::Entero, 3, 'Órdenes con cliente esperando que puede tener abiertas cada vendedor'),
            self::DemoraMinutosAviso => new ParametroDeclarado($this->value, TipoParametro::Entero, 120, 'Minutos que espera una orden abierta antes de avisarle al vendedor que la pidió'),
            // §6.5: motores y cajas van al desarme de interior (el sector con elevador). Códigos del catálogo oficial.
            self::PiezasDeInterior => new ParametroDeclarado($this->value, TipoParametro::Lista, ['0060', '0070', '0200'], 'Piezas del catálogo que se sacan en el desarme de interior (motores y cajas)'),
            self::RechazoFotoObligatoria => new ParametroDeclarado($this->value, TipoParametro::Booleano, false, 'El rechazo de una orden exige una foto'),
            self::RechazoRequiereTomar => new ParametroDeclarado($this->value, TipoParametro::Booleano, true, 'Para rechazar una orden primero hay que tomarla'),
        };
    }
}
