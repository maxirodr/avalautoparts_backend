<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\VehiculosPartidos;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;

/** Un vehículo está partido desde que tiene su chasis (y su cabina) registrados, estén donde estén (§6.4). */
final class VehiculosPartidosPorEloquent implements VehiculosPartidos
{
    public function estaPartido(int $casoId): bool
    {
        return EstructuraVehiculo::query()->where('caso_id', $casoId)->exists();
    }
}
