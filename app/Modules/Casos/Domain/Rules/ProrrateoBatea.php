<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Rules;

use InvalidArgumentException;

/** El costo del camión en partes iguales (§6.1): los centavos que sobran van a la primera unidad y la suma cierra. */
final class ProrrateoBatea
{
    /** @return non-empty-list<int> la parte de cada unidad, en centavos */
    public static function entre(int $costoTotal, int $unidades): array
    {
        if ($unidades < 1 || $costoTotal < 0) {
            throw new InvalidArgumentException('La batea necesita al menos una unidad y un costo que no sea negativo.');
        }

        $parte = intdiv($costoTotal, $unidades);
        $partes = array_fill(0, $unidades, $parte);
        $partes[0] += $costoTotal - $parte * $unidades;

        return $partes;
    }
}
