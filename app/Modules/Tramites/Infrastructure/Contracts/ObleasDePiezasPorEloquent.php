<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Contracts;

use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Domain\Models\Oblea;

/** La oblea vigente de cada pieza. La provisoria que ya se reemplazó no cuenta. */
final class ObleasDePiezasPorEloquent implements ObleasDePiezas
{
    public function numeros(array $piezaIds): array
    {
        if ($piezaIds === []) {
            return [];
        }

        return Oblea::query()->whereIn('pieza_vigente_id', $piezaIds)->get(['numero', 'pieza_vigente_id'])
            ->mapWithKeys(static fn (Oblea $oblea): array => [(int) $oblea->pieza_vigente_id => $oblea->numero])
            ->all();
    }
}
