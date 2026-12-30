<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Enums;

/** Qué pasó con una venta del listado diario del sistema viejo (E1-IMP-07). */
enum EstadoVentaVieja: string
{
    /** Cruzó con una sola pieza y se descontó sola. */
    case Descontada = 'descontada';
    /** No cruzó, o cruzó con más de una: espera que alguien la resuelva a mano. */
    case Pendiente = 'pendiente';
    /** Resuelta a mano: se eligió la pieza y se descontó. */
    case Resuelta = 'resuelta';
    /** Resuelta a mano: no corresponde a ninguna pieza del stock nuevo. */
    case Descartada = 'descartada';
    /** Desapareció del listado («Recuperar Venta»): si se había descontado, la pieza volvió. */
    case Recuperada = 'recuperada';

    public function descontoPieza(): bool
    {
        return $this === self::Descontada || $this === self::Resuelta;
    }
}
