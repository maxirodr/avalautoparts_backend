<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\ModeloDeVehiculo;
use App\Modules\Casos\Contracts\ModelosDeVehiculos;
use App\Modules\Casos\Domain\Models\Modelo;

final class ModelosDeVehiculosPorEloquent implements ModelosDeVehiculos
{
    public function activos(): array
    {
        return array_values(Modelo::query()->with('marca')->where('activo', true)
            ->whereHas('marca', static fn ($q) => $q->where('activo', true))
            ->get()
            ->sortBy(static fn (Modelo $m): string => mb_strtolower("{$m->marca->nombre} {$m->nombre}"))
            ->map(self::dato(...))->all());
    }

    public function porIds(array $modeloIds): array
    {
        if ($modeloIds === []) {
            return [];
        }

        return Modelo::query()->with('marca')->whereKey($modeloIds)->get()
            ->mapWithKeys(static fn (Modelo $m): array => [$m->id => self::dato($m)])->all();
    }

    private static function dato(Modelo $modelo): ModeloDeVehiculo
    {
        return new ModeloDeVehiculo($modelo->marca_id, $modelo->marca->nombre, $modelo->id, $modelo->nombre);
    }
}
