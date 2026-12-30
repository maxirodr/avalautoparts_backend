<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Enums;

/** «Cliente esperando»: el equipo la ve primero, con un límite por vendedor (§6.5). */
enum PrioridadOrden: string
{
    case Normal = 'normal';
    case ClienteEsperando = 'cliente_esperando';
}
