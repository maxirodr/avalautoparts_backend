<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Modules\Predio\Contracts\UbicacionActual;
use App\Modules\Predio\Contracts\UbicacionDeEstructuras;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;

/**
 * Dónde está lo que hay que desarmar (§6.5 «según dónde está el vehículo»; §6.4, D-281: «cada parte tiene su propia
 * ubicación»). Del vehículo entero, su lugar; del partido, el lugar de la parte donde sigue puesta la pieza: el chasis
 * y la cabina pueden estar en predios distintos y la orden no puede ir adonde la pieza no está.
 */
final readonly class LugarDeLasPartes
{
    public function __construct(
        private UbicacionDeVehiculos $vehiculos,
        private UbicacionDeEstructuras $estructuras,
    ) {}

    public static function clave(int $casoId, ?int $estructuraId): string
    {
        return $casoId.':'.($estructuraId ?? 0);
    }

    public function de(int $casoId, ?int $estructuraId): ?UbicacionActual
    {
        return $this->enLote([[$casoId, $estructuraId]])[self::clave($casoId, $estructuraId)] ?? null;
    }

    /**
     * En lote: dos consultas, haya dos pares o cien. La parte que no tiene lugar propio contesta con el del vehículo.
     *
     * @param  list<array{0: int, 1: int|null}>  $pares  caso y parte (null = el vehículo entero)
     * @return array<string, UbicacionActual> por `clave(caso, parte)`; lo que no está en ningún lugar no viene
     */
    public function enLote(array $pares): array
    {
        $casoIds = array_values(array_unique(array_map(static fn (array $par): int => $par[0], $pares)));
        $estructuraIds = array_values(array_unique(array_filter(array_map(static fn (array $par): ?int => $par[1], $pares), is_int(...))));
        $delVehiculo = $this->vehiculos->actuales($casoIds);
        $deLaParte = $this->estructuras->actuales($estructuraIds);

        $lugares = [];
        foreach ($pares as [$casoId, $estructuraId]) {
            $lugar = ($estructuraId === null ? null : $deLaParte[$estructuraId] ?? null) ?? $delVehiculo[$casoId] ?? null;
            if ($lugar !== null) {
                $lugares[self::clave($casoId, $estructuraId)] = $lugar;
            }
        }

        return $lugares;
    }
}
