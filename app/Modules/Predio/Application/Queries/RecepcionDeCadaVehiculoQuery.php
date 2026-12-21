<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Queries;

use App\Modules\Predio\Domain\Models\Recepcion;

/** La recepción de cada vehículo que ya entró: a ella se le siguen sumando fotos (§6.2). */
final readonly class RecepcionDeCadaVehiculoQuery
{
    /**
     * @param  list<int>  $casoIds
     * @return array<int, string> uuid de la última recepción, por caso_id
     */
    public function de(array $casoIds): array
    {
        $porCaso = [];
        foreach (Recepcion::query()->whereIn('caso_id', $casoIds)->orderBy('id')->get(['id', 'uuid', 'caso_id']) as $recepcion) {
            $porCaso[$recepcion->caso_id] = $recepcion->uuid;
        }

        return $porCaso;
    }
}
