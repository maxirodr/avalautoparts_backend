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

    case AvisoStockAniosDeDiferencia = 'ordenes.aviso_stock.anios_de_diferencia';

    case DemoraMinutosAviso = 'ordenes.demora.minutos_aviso';

    case DemoraHorarioDesde = 'ordenes.demora.horario_desde';

    case DemoraHorarioHasta = 'ordenes.demora.horario_hasta';

    case PiezasDeInterior = 'ordenes.interior.piezas';

    case RechazoFotoObligatoria = 'ordenes.rechazo.foto_obligatoria';

    case RechazoRequiereTomar = 'ordenes.rechazo.requiere_tomar';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::ClienteEsperandoLimitePorVendedor => new ParametroDeclarado($this->value, TipoParametro::Entero, 3, 'Órdenes con cliente esperando que puede tener abiertas cada vendedor'),
            // §8 «qué cuenta como "ya lo tenés"»: de arranque, la misma pieza del mismo modelo y del mismo año (dudas.md DN-111).
            self::AvisoStockAniosDeDiferencia => new ParametroDeclarado($this->value, TipoParametro::Entero, 0, 'Años de diferencia con el vehículo hasta los que una pieza del mismo modelo cuenta como igual en el aviso de stock existente'),
            self::DemoraMinutosAviso => new ParametroDeclarado($this->value, TipoParametro::Entero, 120, 'Minutos de trabajo que espera una orden abierta antes de avisarle al vendedor que la pidió'),
            // El horario que declaró el cliente (documento §11: «dentro de su horario (8:30 a 17:30)»), en días hábiles.
            self::DemoraHorarioDesde => new ParametroDeclarado($this->value, TipoParametro::Hora, '08:30', 'Hora desde la que cuenta el tiempo de espera de una orden (días hábiles)'),
            self::DemoraHorarioHasta => new ParametroDeclarado($this->value, TipoParametro::Hora, '17:30', 'Hora hasta la que cuenta el tiempo de espera de una orden (días hábiles)'),
            // §6.5: motores y cajas van al desarme de interior (el sector con elevador). Códigos del catálogo oficial.
            self::PiezasDeInterior => new ParametroDeclarado($this->value, TipoParametro::Lista, ['0060', '0070', '0200'], 'Piezas del catálogo que se sacan en el desarme de interior (motores y cajas)'),
            self::RechazoFotoObligatoria => new ParametroDeclarado($this->value, TipoParametro::Booleano, false, 'El rechazo de una orden exige una foto'),
            self::RechazoRequiereTomar => new ParametroDeclarado($this->value, TipoParametro::Booleano, true, 'Para rechazar una orden primero hay que tomarla'),
        };
    }
}
