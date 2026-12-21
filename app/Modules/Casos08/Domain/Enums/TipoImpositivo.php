<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Enums;

/** La gestión que corresponde según la radicación anterior y la nueva (§6.11). */
enum TipoImpositivo: string
{
    case Baja = 'baja';
    case Alta = 'alta';
    case Cambio = 'cambio';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Baja => 'Baja',
            self::Alta => 'Alta',
            self::Cambio => 'Cambio',
        };
    }
}
