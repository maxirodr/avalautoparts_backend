<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Enums;

/** Quién cobra la patente. La exención solo existe en la provincia (§6.11). */
enum EntePatente: string
{
    case Provincia = 'provincia';
    case Municipio = 'municipio';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Provincia => 'Provincia',
            self::Municipio => 'Municipalidad',
        };
    }
}
