<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Enums;

/** Cómo figura la exención en una cuota (§6.11). Se cuenta en centésimas de cuota para no perder la media. */
enum TipoExencion: string
{
    case Completa = 'completa';
    case Media = 'media';
    case Parcial = 'parcial';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Completa => 'Completa',
            self::Media => 'Media',
            self::Parcial => 'Parcial',
        };
    }

    /** `$registradas`: lo que cargó administración; solo cuenta en la parcial. */
    public function centesimas(int $registradas): int
    {
        return match ($this) {
            self::Completa => 100,
            self::Media => 50,
            self::Parcial => $registradas,
        };
    }
}
