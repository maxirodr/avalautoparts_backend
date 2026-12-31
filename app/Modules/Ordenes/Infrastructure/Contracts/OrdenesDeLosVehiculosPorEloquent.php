<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Contracts;

use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Stock\Contracts\OrdenesDeLosVehiculos;

/** Lo que la compactación le pregunta a las órdenes (§6.4). Solo lectura. */
final class OrdenesDeLosVehiculosPorEloquent implements OrdenesDeLosVehiculos
{
    public function piezasPedidas(array $casoIds): array
    {
        if ($casoIds === []) {
            return [];
        }

        return OrdenDesarme::query()->whereIn('caso_id', $casoIds)->groupBy('caso_id')
            ->selectRaw('caso_id, COUNT(DISTINCT pieza_id) AS n')->toBase()->get()
            ->mapWithKeys(static fn (object $fila): array => [(int) $fila->caso_id => (int) $fila->n])->all();
    }

    public function piezasConOrdenAbierta(array $casoIds): array
    {
        if ($casoIds === []) {
            return [];
        }

        return array_values(OrdenDesarme::query()->whereIn('caso_id', $casoIds)->whereIn('estado', EstadoOrden::abiertas())
            ->distinct()->pluck('pieza_id')->map(static fn (mixed $id): int => (int) $id)->all());
    }
}
