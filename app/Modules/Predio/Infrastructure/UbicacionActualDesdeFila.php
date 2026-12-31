<?php

declare(strict_types=1);

namespace App\Modules\Predio\Infrastructure;

use App\Modules\Predio\Contracts\UbicacionActual;
use App\Modules\Predio\Domain\Enums\SituacionVehiculo;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;

/** Arma la ubicación para mostrar («La Loma · C-3») desde la fila vigente del vehículo o de una de sus partes. */
final class UbicacionActualDesdeFila
{
    /** Relaciones que usa, para cargarlas en una sola consulta. */
    public const array RELACIONES = ['ubicacion', 'sector.zona'];

    public static function de(UbicacionVehiculo $fila): UbicacionActual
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
            estanteriaId: $fila->estanteria_id,
            estructuraId: $fila->estructura_id,
            parte: $fila->parte,
        );
    }
}
