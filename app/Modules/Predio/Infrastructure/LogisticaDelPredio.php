<?php

declare(strict_types=1);

namespace App\Modules\Predio\Infrastructure;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\PredioParaLaLogistica;
use App\Modules\Predio\Application\Queries\OcupacionPredioQuery;
use App\Modules\Predio\Application\Services\VeredictoDeRecepcion;
use App\Modules\Tramites\Contracts\AptitudDelCaso;

final readonly class LogisticaDelPredio implements PredioParaLaLogistica
{
    public function __construct(
        private CasoLookup $casos,
        private VeredictoDeRecepcion $veredicto,
        private OcupacionPredioQuery $ocupacion,
    ) {}

    public function aptitudes(array $casoIds): array
    {
        if ($casoIds === []) {
            return [];
        }

        return array_map(
            static fn (AptitudDelCaso $aptitud): array => ['apto' => $aptitud->apto, 'motivo' => $aptitud->motivo],
            $this->veredicto->deVarios(array_values($this->casos->porIds($casoIds))),
        );
    }

    public function lugaresLibres(): array
    {
        return array_map(static fn (array $predio): array => [
            'uuid' => $predio['uuid'],
            'nombre' => $predio['nombre'],
            'tope' => $predio['tope'],
            'ocupados' => $predio['ocupados'],
            'libres' => $predio['libres'],
        ], $this->ocupacion->porPredio());
    }
}
