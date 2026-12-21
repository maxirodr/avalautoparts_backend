<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Enums;

/** §6.11: de si lleva factura sale el recorrido del 08. */
enum Camino: string
{
    case Espera = 'espera';
    case Corto = 'corto';
    case Largo = 'largo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Espera => 'En espera',
            self::Corto => 'Directo al comprador',
            self::Largo => 'A nombre de Aval',
        };
    }
}
