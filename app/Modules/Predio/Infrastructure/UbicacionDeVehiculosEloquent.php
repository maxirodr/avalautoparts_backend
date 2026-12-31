<?php

declare(strict_types=1);

namespace App\Modules\Predio\Infrastructure;

use App\Modules\Predio\Contracts\UbicacionActual;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;

final class UbicacionDeVehiculosEloquent implements UbicacionDeVehiculos
{
    /** La parte de la que se siguen sacando piezas (D-288): a quien pregunta por «el vehículo» partido se le contesta con ella. */
    private const string PARTE_QUE_SE_DESARMA = 'cabina';

    public function actual(int $casoId): ?UbicacionActual
    {
        return $this->actuales([$casoId])[$casoId] ?? null;
    }

    public function actuales(array $casoIds): array
    {
        if ($casoIds === []) {
            return [];
        }

        $actuales = [];
        // El vehículo entero primero; del partido, la cabina si la tiene y si no el chasis.
        UbicacionVehiculo::query()->vigentes()
            ->whereIn('caso_id', array_values(array_unique($casoIds)))
            ->with(UbicacionActualDesdeFila::RELACIONES)
            ->orderByRaw('estructura_id IS NOT NULL')
            ->orderByRaw('parte = ? DESC', [self::PARTE_QUE_SE_DESARMA])
            ->orderBy('id')
            ->get()
            ->each(function (UbicacionVehiculo $fila) use (&$actuales): void {
                $actuales[$fila->caso_id] ??= UbicacionActualDesdeFila::de($fila);
            });

        return $actuales;
    }
}
