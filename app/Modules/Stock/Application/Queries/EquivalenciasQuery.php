<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Modules\Casos\Contracts\ModeloDeVehiculo;
use App\Modules\Casos\Contracts\ModelosDeVehiculos;
use App\Modules\Stock\Application\Services\Equivalencias;
use App\Modules\Stock\Domain\Models\CodigoEquivalencia;
use App\Modules\Stock\Domain\Models\CodigoEquivalenciaItem;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\PiezaCatalogoData;
use App\Modules\Tramites\Contracts\TipoVehiculo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * La tabla de equivalencias a la vista (§6.5 «queda a la vista de los vendedores») y, en el mostrador, las piezas de
 * otros modelos que le sirven igual a un vehículo.
 */
final readonly class EquivalenciasQuery
{
    public function __construct(
        private CatalogoPiezas $catalogo,
        private ModelosDeVehiculos $modelos,
        private Equivalencias $equivalencias,
    ) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function listado(?int $piezaCatalogoId, ?int $modeloId, ?string $buscar, int $porPagina): LengthAwarePaginator
    {
        $prefijo = $buscar === null ? null : addcslashes(mb_strtoupper($buscar), '%_\\').'%';
        $pagina = CodigoEquivalencia::query()->with('items')
            ->when($piezaCatalogoId !== null, static fn (Builder $q): Builder => $q->where('pieza_catalogo_id', $piezaCatalogoId))
            ->when($modeloId !== null, static fn (Builder $q): Builder => $q->whereHas('items', static fn ($i) => $i->where('modelo_id', $modeloId)))
            ->when($prefijo !== null, static fn (Builder $q): Builder => $q->where('codigo', 'like', $prefijo))
            ->orderBy('codigo')->paginate($porPagina);

        $filas = $this->presentar($pagina->items());

        return $pagina->through(static fn (CodigoEquivalencia $codigo): array => $filas[$codigo->id]);
    }

    /** @return array<string, mixed> */
    public function uno(CodigoEquivalencia $codigo): array
    {
        return $this->presentar([$codigo->loadMissing('items')])[$codigo->id];
    }

    /** @return array<string, mixed> las piezas del catálogo y los modelos con los que se arma un código */
    public function opciones(): array
    {
        $piezas = [];
        foreach (TipoVehiculo::cases() as $tipo) {
            foreach ($this->catalogo->paraTipoVehiculo($tipo) as $pieza) {
                $piezas[$pieza->id] = ['id' => $pieza->id, 'codigo' => $pieza->codigoOficial, 'nombre' => $pieza->descripcion];
            }
        }
        usort($piezas, static fn (array $a, array $b): int => strcmp($a['nombre'], $b['nombre']));

        return [
            'piezas' => $piezas,
            'modelos' => array_map(static fn (ModeloDeVehiculo $m): array => [
                'marca_id' => $m->marcaId, 'marca' => $m->marca, 'modelo_id' => $m->modeloId, 'modelo' => $m->modelo,
            ], $this->modelos->activos()),
        ];
    }

    /**
     * Lo que hay en el stock (en estantería o todavía puesto) de otros modelos o años que comparten un código con ese vehículo.
     *
     * @return LengthAwarePaginator<int, MostradorPieza>
     */
    public function delMostrador(int $piezaCatalogoId, int $modeloId, int $anio, int $porPagina): LengthAwarePaginator
    {
        $rangos = $this->equivalencias->rangos([$piezaCatalogoId], $modeloId, $anio)[$piezaCatalogoId] ?? [];

        return MostradorPieza::query()->where('pieza_catalogo_id', $piezaCatalogoId)
            ->where(static function (Builder $q) use ($rangos): void {
                $q->whereRaw('1 = 0');
                foreach ($rangos as $rango) {
                    $q->orWhere(static fn (Builder $r): Builder => $r->where('modelo_id', $rango['modelo_id'])->whereBetween('anio', [$rango['anio_desde'], $rango['anio_hasta']]));
                }
            })
            // La del mismo modelo y año ya la trae la búsqueda común: acá van las otras.
            ->whereNot(static fn (Builder $q): Builder => $q->where('modelo_id', $modeloId)->where('anio', $anio))
            ->orderBy('donde')->orderBy('ubicacion_id')->orderBy('rp')->orderBy('pieza_id')
            ->paginate($porPagina);
    }

    /**
     * @param  array<int, CodigoEquivalencia>  $codigos
     * @return array<int, array<string, mixed>> por id
     */
    private function presentar(array $codigos): array
    {
        $catalogo = $this->catalogo->porIds(array_values(array_unique(array_map(static fn (CodigoEquivalencia $c): int => $c->pieza_catalogo_id, $codigos))));
        $modeloIds = [];
        foreach ($codigos as $codigo) {
            foreach ($codigo->items as $item) {
                $modeloIds[$item->modelo_id] = true;
            }
        }
        $modelos = $this->modelos->porIds(array_keys($modeloIds));
        $filas = [];

        foreach ($codigos as $codigo) {
            $pieza = $catalogo[$codigo->pieza_catalogo_id] ?? null;
            $filas[$codigo->id] = [
                'uuid' => $codigo->uuid,
                'codigo' => $codigo->codigo,
                'descripcion' => $codigo->descripcion,
                'pieza' => self::pieza($codigo->pieza_catalogo_id, $pieza),
                'modelos' => array_values($codigo->items->map(static fn (CodigoEquivalenciaItem $item): array => [
                    'marca_id' => $item->marca_id,
                    'marca' => ($modelos[$item->modelo_id] ?? null)?->marca,
                    'modelo_id' => $item->modelo_id,
                    'modelo' => ($modelos[$item->modelo_id] ?? null)?->modelo,
                    'anio_desde' => $item->anio_desde,
                    'anio_hasta' => $item->anio_hasta,
                    'nota' => $item->nota,
                ])->all()),
            ];
        }

        return $filas;
    }

    /** @return array{id: int, codigo: string|null, nombre: string|null} */
    private static function pieza(int $id, ?PiezaCatalogoData $pieza): array
    {
        return ['id' => $id, 'codigo' => $pieza?->codigoOficial, 'nombre' => $pieza?->descripcion];
    }
}
