<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Queries;

use App\Modules\Tramites\Domain\Catalogo\IndiceCatalogo;
use App\Modules\Tramites\Domain\Catalogo\PiezaDelIndice;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogoAlias;

/** Arma el índice de correspondencias con todo el catálogo (activo o no) y sus alias: son ~200 filas. */
final class IndiceCatalogoQuery
{
    public function get(): IndiceCatalogo
    {
        $piezas = PiezaCatalogo::query()
            ->with('alias')
            ->get()
            ->map(static fn (PiezaCatalogo $pieza): PiezaDelIndice => new PiezaDelIndice(
                id: $pieza->id,
                descripcion: $pieza->descripcion,
                activa: $pieza->activo,
                alias: array_values($pieza->alias->map(static fn (PiezaCatalogoAlias $alias): string => $alias->alias)->all()),
            ));

        return new IndiceCatalogo($piezas);
    }
}
