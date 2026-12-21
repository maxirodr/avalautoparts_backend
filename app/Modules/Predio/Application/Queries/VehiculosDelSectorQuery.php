<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Queries;

use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Casos\Contracts\DatosVehiculo;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;

/** Qué vehículos hay parados en un sector, para encontrar uno sin caminar el predio (C.3). */
final readonly class VehiculosDelSectorQuery
{
    public function __construct(private DatosDeVehiculos $vehiculos) {}

    /** @return list<array{uuid: string, rp: int|null, dominio: string|null, marca: string|null, modelo: string|null, anio: int|null}> */
    public function de(Sector $sector): array
    {
        $casoIds = array_values(UbicacionVehiculo::query()->vigentes()
            ->where('sector_id', $sector->id)
            ->orderBy('desde_at')->orderBy('id')
            ->pluck('caso_id')->unique()->all());
        $datos = $this->vehiculos->de($casoIds);

        return array_values(array_map(fn (DatosVehiculo $v): array => [
            'uuid' => $v->casoUuid,
            'rp' => $v->rp,
            'dominio' => $v->dominio,
            'marca' => $v->marca,
            'modelo' => $v->modelo,
            'anio' => $v->anio,
        ], array_filter(array_map(fn (int $id): ?DatosVehiculo => $datos[$id] ?? null, $casoIds))));
    }
}
