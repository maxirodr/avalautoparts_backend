<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Catalogo;

use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\PiezaCatalogoData;
use App\Modules\Tramites\Contracts\TipoVehiculo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;

final class EloquentCatalogoPiezas implements CatalogoPiezas
{
    public function paraTipoVehiculo(TipoVehiculo $tipo): array
    {
        $columna = match ($tipo) {
            TipoVehiculo::Auto => 'aplica_auto',
            TipoVehiculo::Camioneta => 'aplica_camioneta',
            TipoVehiculo::Camion => 'aplica_camion',
        };

        return array_values(PiezaCatalogo::query()
            ->where('activo', true)
            ->where($columna, true)
            ->orderByRaw('codigo_oficial IS NULL')
            ->orderBy('codigo_oficial')
            ->orderBy('descripcion')
            ->get()
            ->map(self::aData(...))
            ->all());
    }

    public function porId(int $piezaCatalogoId): ?PiezaCatalogoData
    {
        $pieza = PiezaCatalogo::query()->find($piezaCatalogoId);

        return $pieza === null ? null : self::aData($pieza);
    }

    public function porCodigoOficial(string $codigo): ?PiezaCatalogoData
    {
        $pieza = PiezaCatalogo::query()->where('codigo_oficial', $codigo)->first();

        return $pieza === null ? null : self::aData($pieza);
    }

    public function porUuids(array $uuids): array
    {
        if ($uuids === []) {
            return [];
        }

        return PiezaCatalogo::query()->whereIn('uuid', $uuids)->get()
            ->mapWithKeys(fn (PiezaCatalogo $pieza): array => [$pieza->uuid => self::aData($pieza)])
            ->all();
    }

    public function porIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return PiezaCatalogo::query()->whereKey($ids)->get()
            ->mapWithKeys(fn (PiezaCatalogo $pieza): array => [$pieza->id => self::aData($pieza)])
            ->all();
    }

    public function condicionDeEntrega(int $piezaCatalogoId): ?string
    {
        return $this->porId($piezaCatalogoId)?->condicionEntrega;
    }

    private static function aData(PiezaCatalogo $pieza): PiezaCatalogoData
    {
        return new PiezaCatalogoData(
            id: $pieza->id,
            uuid: $pieza->uuid,
            codigoOficial: $pieza->codigo_oficial,
            descripcion: $pieza->descripcion,
            clase: $pieza->clase?->value,
            aplicaAuto: $pieza->aplica_auto,
            aplicaCamioneta: $pieza->aplica_camioneta,
            aplicaCamion: $pieza->aplica_camion,
            requiereIngeniero: $pieza->requiere_ingeniero,
            tieneNumeroGrabado: $pieza->tiene_numero_grabado,
            condicionEntrega: $pieza->condicion_entrega,
            origen: $pieza->origen->value,
            activo: $pieza->activo,
        );
    }
}
