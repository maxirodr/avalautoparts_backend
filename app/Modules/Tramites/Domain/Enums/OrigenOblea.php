<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

/** De dónde salió la oblea: la emitió el ente para esa baja (04D), del stock comprado (IPV) o de la migración. */
enum OrigenOblea: string
{
    case EmitidaPorBaja = 'emitida_por_baja';
    case StockPropio = 'stock_propio';
    case Migracion = 'migracion';
}
