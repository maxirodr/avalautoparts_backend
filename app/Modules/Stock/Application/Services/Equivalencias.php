<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Services;

use App\Modules\Stock\Domain\Models\CodigoEquivalencia;
use App\Modules\Stock\Domain\Models\CodigoEquivalenciaItem;

/**
 * Qué otros modelos y años llevan la misma pieza que un vehículo (§6.5): los de cada código de equivalencia de esa
 * pieza que incluye al modelo y al año del vehículo. Con la tabla vacía no hay equivalentes.
 */
final class Equivalencias
{
    /**
     * @param  list<int>  $piezaCatalogoIds
     * @return array<int, list<array{codigo: string, modelo_id: int, anio_desde: int, anio_hasta: int}>> por pieza del catálogo
     */
    public function rangos(array $piezaCatalogoIds, int $modeloId, int $anio): array
    {
        if ($piezaCatalogoIds === []) {
            return [];
        }

        $codigos = CodigoEquivalencia::query()->with('items')
            ->whereIn('pieza_catalogo_id', $piezaCatalogoIds)
            ->whereHas('items', static fn ($q) => $q->where('modelo_id', $modeloId)->where('anio_desde', '<=', $anio)->where('anio_hasta', '>=', $anio))
            ->orderBy('codigo')->get();

        $rangos = [];
        foreach ($codigos as $codigo) {
            foreach ($codigo->items as $item) {
                $rangos[$codigo->pieza_catalogo_id][] = self::rango($codigo->codigo, $item);
            }
        }

        return $rangos;
    }

    /** @return array{codigo: string, modelo_id: int, anio_desde: int, anio_hasta: int} */
    private static function rango(string $codigo, CodigoEquivalenciaItem $item): array
    {
        return ['codigo' => $codigo, 'modelo_id' => $item->modelo_id, 'anio_desde' => $item->anio_desde, 'anio_hasta' => $item->anio_hasta];
    }
}
