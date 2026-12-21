<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Enums;

/** El vehículo entra y sale del padrón de un ente (§6.11). */
enum MomentoImpositivo: string
{
    case Entrada = 'entrada';
    case Salida = 'salida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Entrada => 'A la entrada',
            self::Salida => 'A la salida',
        };
    }
}
