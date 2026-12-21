<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Enums;

/** Quién paga el mantenimiento (§6.11): si ya se vendió, el cliente; si no, la empresa. */
enum ACargoDe: string
{
    case Cliente = 'cliente';
    case Aval = 'aval';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Cliente => 'Del cliente',
            self::Aval => 'De la empresa',
        };
    }
}
