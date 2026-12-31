<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

/** Qué cambia el ajuste en el stock (§6.4): el lugar de la pieza, o la pieza sale del stock. */
enum TipoAjusteStock: string
{
    case Ubicacion = 'ubicacion';
    case Baja = 'baja';
}
