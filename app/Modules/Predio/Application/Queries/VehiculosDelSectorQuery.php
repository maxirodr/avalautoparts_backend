<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Queries;

use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;

/** Qué vehículos hay parados en un sector, para encontrar uno sin caminar el predio (C.3). */
final readonly class VehiculosDelSectorQuery
{
    public function __construct(private DatosDeVehiculos $vehiculos) {}

    /**
     * Las partes de un vehículo partido aparecen cada una en su sector, con su RP y cuál es (`parte`).
     *
     * @return list<array{uuid: string, rp: int|null, dominio: string|null, marca: string|null, modelo: string|null, anio: int|null, parte: string|null}>
     */
    public function de(Sector $sector): array
    {
        $filas = UbicacionVehiculo::query()->vigentes()
            ->where('sector_id', $sector->id)
            ->orderBy('desde_at')->orderBy('id')
            ->get(['caso_id', 'parte']);
        $datos = $this->vehiculos->de(array_values($filas->pluck('caso_id')->unique()->all()));

        $vehiculos = [];
        foreach ($filas as $fila) {
            $v = $datos[$fila->caso_id] ?? null;
            if ($v === null) {
                continue;
            }
            $vehiculos[] = [
                'uuid' => $v->casoUuid,
                'rp' => $v->rp,
                'dominio' => $v->dominio,
                'marca' => $v->marca,
                'modelo' => $v->modelo,
                'anio' => $v->anio,
                'parte' => $fila->parte,
            ];
        }

        return $vehiculos;
    }
}
