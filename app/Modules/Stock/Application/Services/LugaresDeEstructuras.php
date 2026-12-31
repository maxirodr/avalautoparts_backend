<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Services;

use App\Modules\Predio\Contracts\UbicacionActual;
use App\Modules\Predio\Contracts\UbicacionDeEstructuras;
use App\Modules\Stock\Domain\Models\Estanteria;

/**
 * Dónde está cada parte de un vehículo partido, en palabras (§6.4): «La Loma · C-3» si está en un sector del predio,
 * «Ruta · Lugar 2» si ocupa un lugar del depósito. La ubicación la guarda Predio; el nombre del lugar del depósito
 * es de Stock.
 */
final readonly class LugaresDeEstructuras
{
    public const string SIN_UBICACION = 'Sin ubicación cargada';

    public function __construct(private UbicacionDeEstructuras $ubicaciones) {}

    /**
     * @param  list<int>  $estructuraIds
     * @return array<int, UbicacionActual> por estructura_id
     */
    public function de(array $estructuraIds): array
    {
        return $this->ubicaciones->actuales($estructuraIds);
    }

    /**
     * @param  array<int, UbicacionActual>  $lugares
     * @return array<int, string> estructura_id → etiqueta
     */
    public function etiquetas(array $lugares): array
    {
        $estanteriaIds = array_values(array_filter(array_map(static fn (UbicacionActual $l): ?int => $l->estanteriaId, $lugares)));
        $nombres = $estanteriaIds === [] ? [] : Estanteria::query()->whereKey($estanteriaIds)->pluck('nombre', 'id')->all();

        return array_map(static function (UbicacionActual $lugar) use ($nombres): string {
            $lugarDelDeposito = $lugar->estanteriaId === null ? null : ($nombres[$lugar->estanteriaId] ?? null);

            return $lugarDelDeposito === null ? $lugar->etiqueta : "{$lugar->ubicacionNombre} · {$lugarDelDeposito}";
        }, $lugares);
    }
}
