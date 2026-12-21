<?php

declare(strict_types=1);

namespace App\Modules\Predio\Infrastructure;

use App\Modules\Predio\Contracts\UbicacionActual;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Domain\Enums\SituacionVehiculo;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;

final class UbicacionDeVehiculosEloquent implements UbicacionDeVehiculos
{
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
        UbicacionVehiculo::query()->vigentes()
            ->whereIn('caso_id', array_values(array_unique($casoIds)))
            ->whereNull('estructura_id')
            ->with(['ubicacion', 'sector.zona'])
            ->get()
            ->each(function (UbicacionVehiculo $fila) use (&$actuales): void {
                $actuales[$fila->caso_id] = $this->aDto($fila);
            });

        return $actuales;
    }

    private function aDto(UbicacionVehiculo $fila): UbicacionActual
    {
        $zona = $fila->sector?->zona;
        $sectorEtiqueta = $fila->sector === null ? null : $fila->sector->etiqueta($fila->sector->zona->letra);
        $nombre = $fila->ubicacion?->nombre;

        $etiqueta = match ($fila->situacion) {
            SituacionVehiculo::EnTransito => 'Viajando',
            default => implode(' · ', array_filter([$nombre, $sectorEtiqueta])),
        };

        return new UbicacionActual(
            casoId: $fila->caso_id,
            situacion: $fila->situacion->value,
            ubicacionId: $fila->ubicacion_id,
            ubicacionNombre: $nombre,
            zonaId: $zona?->id,
            zonaLetra: $zona?->letra,
            sectorId: $fila->sector_id,
            sectorEtiqueta: $sectorEtiqueta,
            esProvisoria: (bool) $fila->sector?->es_provisorio,
            desde: $fila->desde_at,
            etiqueta: $etiqueta,
        );
    }
}
