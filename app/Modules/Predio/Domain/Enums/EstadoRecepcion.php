<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Enums;

/** `cerrada` = dado por recibido (§6.2): recién ahí las piezas quedan en el stock. */
enum EstadoRecepcion: string
{
    case Borrador = 'borrador';
    case Cerrada = 'cerrada';
}
