<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Casos\Contracts\DatosVehiculo;
use App\Modules\Casos\Domain\Models\Caso;

final class DatosDeVehiculosPorEloquent implements DatosDeVehiculos
{
    public function de(array $casoIds): array
    {
        return Caso::query()->whereKey($casoIds)
            ->with(['vehiculo.marca', 'vehiculo.modelo', 'vehiculo.combustible'])
            ->get()
            ->mapWithKeys(static function (Caso $caso): array {
                $vehiculo = $caso->vehiculo;

                return [$caso->id => new DatosVehiculo(
                    casoId: $caso->id,
                    casoUuid: $caso->uuid,
                    rp: $caso->rp,
                    dominio: $vehiculo?->dominio,
                    marcaId: $vehiculo?->marca_id,
                    marca: $vehiculo?->marca?->nombre,
                    modeloId: $vehiculo?->modelo_id,
                    modelo: $vehiculo?->modelo?->nombre,
                    version: $vehiculo?->submodelo,
                    anio: $vehiculo?->anio,
                    combustible: $vehiculo?->combustible?->nombre,
                    tipoVehiculo: $vehiculo?->tipo_vehiculo?->value,
                )];
            })
            ->all();
    }
}
