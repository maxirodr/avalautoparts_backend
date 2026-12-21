<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Controllers;

use App\Modules\Predio\Application\Queries\OcupacionPredioQuery;
use App\Modules\Predio\Application\Queries\VehiculosDelSectorQuery;
use App\Modules\Predio\Domain\Models\Sector;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * La ocupación del predio se ve de dos maneras (§6.2, C.3): en el celular, solo los lugares libres de cada
 * sector; en la computadora, la planificación con cada predio y el resumen de todos juntos.
 */
final readonly class OcupacionController
{
    public function __construct(private OcupacionPredioQuery $ocupacion) {}

    /** Celular: cuántos lugares libres hay en cada sector y dónde ponerlo, nada más. */
    public function lugaresLibres(): JsonResponse
    {
        $predios = array_map(fn (array $predio): array => [
            'uuid' => $predio['uuid'],
            'nombre' => $predio['nombre'],
            'sectores' => array_merge(...array_map(fn (array $zona): array => array_map(fn (array $sector): array => [
                'uuid' => $sector['uuid'],
                'etiqueta' => $sector['etiqueta'],
                'es_provisorio' => $sector['es_provisorio'],
                'libres' => $sector['libres'],
                'lleno' => $sector['lleno'],
            ], $zona['sectores']), $predio['zonas'])),
        ], $this->ocupacion->porPredio());

        return ApiResponse::success($predios);
    }

    /** Al abrir un sector: qué vehículos hay parados ahí. */
    public function vehiculosDelSector(Sector $sector, VehiculosDelSectorQuery $vehiculos): JsonResponse
    {
        return ApiResponse::success($vehiculos->de($sector));
    }

    /** Computadora: cada predio con sus zonas y sectores, y el resumen de todos los predios juntos. */
    public function planificacion(): JsonResponse
    {
        $predios = $this->ocupacion->porPredio();
        $tope = array_sum(array_column($predios, 'tope'));
        $ocupados = array_sum(array_column($predios, 'ocupados'));

        return ApiResponse::success([
            'resumen' => [
                'tope' => $tope,
                'ocupados' => $ocupados,
                'libres' => max($tope - $ocupados, 0),
                'porcentaje_ocupado' => $tope === 0 ? 0 : (int) round($ocupados * 100 / $tope),
                'recibidos_hoy' => $this->ocupacion->recibidosHoy(),
                'sin_identificar' => $this->ocupacion->sinIdentificar(),
            ],
            'predios' => array_map(fn (array $predio): array => $predio + [
                'porcentaje_ocupado' => $predio['tope'] === 0 ? 0 : (int) round($predio['ocupados'] * 100 / $predio['tope']),
            ], $predios),
        ]);
    }
}
