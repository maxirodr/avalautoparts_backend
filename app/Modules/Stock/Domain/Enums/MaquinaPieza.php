<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

/** Qué cambió en cada renglón de la historia de la pieza (§6.4 ficha: "todo lo que le pasó"). */
enum MaquinaPieza: string
{
    case Alta = 'alta';
    case Confirmacion = 'confirmacion';
    case Situacion = 'situacion';
    case Habilitacion = 'habilitacion';
    case EstadoComercial = 'estado_comercial';
    case Conservacion = 'conservacion';
    case VentaDirecta = 'venta_directa';
    case Oblea = 'oblea';
    case Faltante = 'faltante';
    // En qué parte del vehículo partido quedó puesta: chasis o cabina (§6.4, D-307).
    case Grupo = 'grupo';
}
