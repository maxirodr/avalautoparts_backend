<?php

declare(strict_types=1);

namespace App\Modules\Predio\Infrastructure;

use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\UbicacionResumen;
use App\Modules\Predio\Domain\Enums\TipoUbicacion;
use App\Modules\Predio\Domain\Models\Ubicacion;

final class UbicacionesEloquent implements Ubicaciones
{
    public function propiasActivas(): array
    {
        return array_values(Ubicacion::query()
            ->where('tipo', TipoUbicacion::Propia)
            ->where('activo', true)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get()
            ->map(fn (Ubicacion $ubicacion): UbicacionResumen => $this->resumen($ubicacion))
            ->all());
    }

    public function porId(int $id): ?UbicacionResumen
    {
        $ubicacion = Ubicacion::query()->find($id);

        return $ubicacion === null ? null : $this->resumen($ubicacion);
    }

    public function porUuid(string $uuid): ?UbicacionResumen
    {
        $ubicacion = Ubicacion::query()->where('uuid', $uuid)->first();

        return $ubicacion === null ? null : $this->resumen($ubicacion);
    }

    private function resumen(Ubicacion $ubicacion): UbicacionResumen
    {
        return new UbicacionResumen($ubicacion->id, $ubicacion->uuid, $ubicacion->nombre);
    }
}
