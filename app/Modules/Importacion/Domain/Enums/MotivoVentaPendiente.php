<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Enums;

enum MotivoVentaPendiente: string
{
    case NoCruza = 'no_cruza';
    case MasDeUna = 'mas_de_una';
    case NoDisponible = 'no_disponible';

    public function texto(): string
    {
        return match ($this) {
            self::NoCruza => 'No coincide con ninguna pieza del stock.',
            self::MasDeUna => 'Coincide con más de una pieza: elegí cuál se vendió.',
            self::NoDisponible => 'La pieza que coincide ya no está disponible (vendida, reservada o comprometida).',
        };
    }
}
