<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Rules;

/** El costo en dólares pasado a pesos con el valor medio de la cotización (§6.1), redondeado al centavo. */
final class CostoEnPesos
{
    /** @param  numeric-string  $promedio  con hasta cuatro decimales */
    public static function de(int $centavosUsd, string $promedio): int
    {
        $diezMilesimos = (int) bcmul($promedio, '10000', 0);

        return intdiv($centavosUsd * $diezMilesimos + 5000, 10000);
    }
}
