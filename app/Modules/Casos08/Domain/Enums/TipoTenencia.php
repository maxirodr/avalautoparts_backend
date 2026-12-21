<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Enums;

/** Las dos situaciones del vehículo a nombre de Aval (§6.11). */
enum TipoTenencia: string
{
    case Estadia = 'estadia';
    case Flota = 'flota';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Estadia => 'Estadía',
            self::Flota => 'Flota',
        };
    }
}
