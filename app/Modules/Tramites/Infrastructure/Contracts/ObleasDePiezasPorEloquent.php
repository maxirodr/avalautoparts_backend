<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Contracts;

use App\Modules\Tramites\Contracts\ObleaDePieza;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Domain\Models\Tramite;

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

    public function deLaPieza(int $piezaId): ?ObleaDePieza
    {
        $oblea = Oblea::query()->where('pieza_vigente_id', $piezaId)->first();
        if ($oblea === null) {
            return null;
        }

        $tramite = Tramite::query()->find($oblea->tramite_id);
        $habilitada = $tramite !== null && ($tramite->estado === TramiteEstado::Finalizado || $tramite->circuito === CircuitoBaja::DigitalIpv);

        return new ObleaDePieza(
            numero: $oblea->numero,
            pegada: $oblea->pegada_at !== null,
            perdida: $oblea->perdida_at !== null,
            sePuedePegar: $habilitada && $oblea->pegada_at === null && $oblea->perdida_at === null,
        );
    }
}
