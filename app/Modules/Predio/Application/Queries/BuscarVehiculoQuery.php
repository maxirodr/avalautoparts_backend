<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Queries;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasoResumen;

/**
 * El vehículo que tiene adelante el receptor (§6.2): por patente, número de chasis o RP, en un solo campo.
 * Un caso anulado sale de las listas de trabajo (§6.1): no aparece.
 */
final readonly class BuscarVehiculoQuery
{
    public function __construct(
        private CasoLookup $casos,
        private CasoBloqueos $bloqueos,
    ) {}

    /** @return list<CasoResumen> */
    public function buscar(string $texto): array
    {
        $porRp = ctype_digit($texto) && strlen($texto) <= 9 ? $this->casos->porRp((int) $texto) : null;

        $encontrados = [];
        foreach ([...($porRp === null ? [] : [$porRp]), ...$this->casos->porDominio($texto), ...$this->casos->porChasis($texto)] as $caso) {
            if (! isset($encontrados[$caso->id]) && ! $this->bloqueos->estaAnulado($caso->id)) {
                $encontrados[$caso->id] = $caso;
            }
        }

        return array_values($encontrados);
    }
}
