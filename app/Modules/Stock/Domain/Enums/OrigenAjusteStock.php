<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

/** De dónde nace el ajuste (§6.4): el que nace del rechazo de una orden espera la aprobación de un superior. */
enum OrigenAjusteStock: string
{
    case RechazoOrden = 'rechazo_orden';
    case Faltante = 'faltante';
    case Otro = 'otro';
}
