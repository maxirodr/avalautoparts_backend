<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Modules\Stock\Application\Data\FiltrosDelMostrador;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use App\Shared\Obleas\NumeroOblea;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * El "¿lo tenés?" del mostrador (§6.4, ADR-008 §3): primero lo que está en estantería, por sucursal, y después lo
 * que sigue puesto en los vehículos. Una sola tabla, por igualdad sobre columnas indexadas.
 * Buscando por año, los vehículos sin año cargado van al final en lugar de esconderse: pueden ser ese.
 */
final class ConsultaMostradorQuery
{
    /** @return LengthAwarePaginator<int, MostradorPieza> */
    public function buscar(FiltrosDelMostrador $filtros, int $porPagina): LengthAwarePaginator
    {
        $iguales = [
            'pieza_catalogo_id' => $filtros->piezaCatalogoId,
            'rp' => $filtros->rp,
            'oblea_sin_ceros' => $filtros->oblea === null ? null : NumeroOblea::identidadDeLectura($filtros->oblea),
            'codigo_historico' => $filtros->codigoHistorico,
            'marca_id' => $filtros->marcaId,
            'modelo_id' => $filtros->modeloId,
            'version' => $filtros->version,
            'combustible' => $filtros->combustible,
            'ubicacion_id' => $filtros->ubicacionId,
            'estanteria_id' => $filtros->estanteriaId,
            'sector_id' => $filtros->sectorId,
        ];

        return MostradorPieza::query()
            ->where(array_filter($iguales, static fn (int|string|null $valor): bool => $valor !== null))
            ->when($filtros->anio !== null, static fn (Builder $q): Builder => $q
                ->where(static fn (Builder $q): Builder => $q->where('anio', $filtros->anio)->orWhereNull('anio'))
                ->orderByRaw('anio IS NULL'))
            ->orderBy('donde')
            ->orderBy('ubicacion_id')
            ->orderBy('rp')
            ->orderBy('pieza_id')
            ->paginate($porPagina);
    }
}
