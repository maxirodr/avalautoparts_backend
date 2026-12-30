<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Queries;

use App\Modules\Importacion\Domain\Enums\EstadoFila;
use App\Modules\Importacion\Domain\Models\Importacion;
use App\Modules\Importacion\Domain\Models\ImportacionFila;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** El registro de corridas y las filas de una corrida (la vista previa y el informe por fila). */
final class CorridasQuery
{
    /** Filtros de las filas: los estados, más «con aviso» (cargadas con algo para revisar). */
    public const array FILTROS = ['valida', 'error', 'omitida', 'aplicada', 'con_aviso'];

    /** @return LengthAwarePaginator<int, Importacion> */
    public function corridas(int $porPagina): LengthAwarePaginator
    {
        return Importacion::query()->orderByDesc('id')->paginate($porPagina);
    }

    public function corrida(string $uuid): Importacion
    {
        return Importacion::query()->where('uuid', $uuid)->firstOrFail();
    }

    /** @return LengthAwarePaginator<int, ImportacionFila> */
    public function filas(Importacion $importacion, ?string $filtro, int $porPagina): LengthAwarePaginator
    {
        return ImportacionFila::query()
            ->where('importacion_id', $importacion->id)
            ->when($filtro === 'con_aviso', fn ($q) => $q->whereNotNull('avisos'))
            ->when($filtro !== null && $filtro !== 'con_aviso', fn ($q) => $q->where('estado', EstadoFila::from((string) $filtro)->value))
            ->orderBy('numero_fila')
            ->paginate($porPagina);
    }

    /** @return array<string, int> código de aviso → filas */
    public function avisosPorMotivo(Importacion $importacion): array
    {
        $conteo = [];

        foreach (ImportacionFila::query()->where('importacion_id', $importacion->id)->whereNotNull('avisos')->select(['id', 'avisos'])->lazyById() as $fila) {
            foreach ($fila->avisos ?? [] as $aviso) {
                $conteo[$aviso['codigo']] = ($conteo[$aviso['codigo']] ?? 0) + 1;
            }
        }

        return $conteo;
    }
}
