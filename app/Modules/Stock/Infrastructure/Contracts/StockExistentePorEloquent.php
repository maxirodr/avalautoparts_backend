<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Stock\Application\Services\Equivalencias;
use App\Modules\Stock\Contracts\PiezaYaEnDeposito;
use App\Modules\Stock\Contracts\StockExistente;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lee de la consulta del mostrador (ADR-008): la fila ya trae el modelo, el año y dónde está cada pieza. Es un aviso,
 * no una regla: nada se bloquea con esto. Una consulta por vehículo, no una por pieza.
 */
final readonly class StockExistentePorEloquent implements StockExistente
{
    private const string FUERA_DEL_VEHICULO = 'estanteria';

    public function __construct(private Equivalencias $equivalencias) {}

    public function paraPiezas(array $piezaIds, int $aniosDeDiferencia = 0): array
    {
        if ($piezaIds === []) {
            return [];
        }

        $pedidas = MostradorPieza::query()->whereIn('pieza_id', $piezaIds)->whereNotNull('modelo_id')->whereNotNull('anio')->get();
        $resultado = [];

        foreach ($pedidas->groupBy(static fn (MostradorPieza $p): string => "{$p->modelo_id}:{$p->anio}") as $delVehiculo) {
            $resultado += $this->delMismoVehiculo($delVehiculo, max(0, $aniosDeDiferencia));
        }

        return $resultado;
    }

    /**
     * @param  Collection<int, MostradorPieza>  $pedidas  piezas de vehículos del mismo modelo y año
     * @return array<int, array{cantidad: int, piezas: list<PiezaYaEnDeposito>}>
     */
    private function delMismoVehiculo(Collection $pedidas, int $tolerancia): array
    {
        $modeloId = (int) $pedidas->first()?->modelo_id;
        $anio = (int) $pedidas->first()?->anio;
        $catalogoIds = array_values($pedidas->pluck('pieza_catalogo_id')->unique()->map(static fn (mixed $id): int => (int) $id)->all());
        $rangos = $this->equivalencias->rangos($catalogoIds, $modeloId, $anio);

        $enDeposito = MostradorPieza::query()
            ->where('donde', self::FUERA_DEL_VEHICULO)->where('reservada', false)
            ->whereNotIn('pieza_id', $pedidas->pluck('pieza_id')->all())
            ->where(function (Builder $q) use ($catalogoIds, $modeloId, $anio, $tolerancia, $rangos): void {
                $q->where(static fn (Builder $igual): Builder => $igual->whereIn('pieza_catalogo_id', $catalogoIds)
                    ->where('modelo_id', $modeloId)->whereBetween('anio', [$anio - $tolerancia, $anio + $tolerancia]));
                foreach ($rangos as $catalogoId => $deLaPieza) {
                    foreach ($deLaPieza as $rango) {
                        $q->orWhere(static fn (Builder $equivalente): Builder => $equivalente->where('pieza_catalogo_id', $catalogoId)
                            ->where('modelo_id', $rango['modelo_id'])->whereBetween('anio', [$rango['anio_desde'], $rango['anio_hasta']]));
                    }
                }
            })
            ->orderBy('ubicacion_id')->orderBy('rp')->orderBy('pieza_id')->get()->groupBy('pieza_catalogo_id');

        $resultado = [];
        foreach ($pedidas as $pedida) {
            $candidatas = $enDeposito->get($pedida->pieza_catalogo_id) ?? new Collection;
            $datos = $candidatas
                ->map(static fn (MostradorPieza $fila): PiezaYaEnDeposito => self::dato($fila, $modeloId, $anio, $tolerancia, $rangos[$pedida->pieza_catalogo_id] ?? []))
                ->sortBy(static fn (PiezaYaEnDeposito $p): int => $p->equivalente ? 1 : 0)->values();
            if ($datos->isNotEmpty()) {
                $resultado[$pedida->pieza_id] = ['cantidad' => $datos->count(), 'piezas' => array_values($datos->take(self::DETALLE_MAXIMO)->all())];
            }
        }

        return $resultado;
    }

    /** @param  list<array{codigo: string, modelo_id: int, anio_desde: int, anio_hasta: int}>  $rangos */
    private static function dato(MostradorPieza $fila, int $modeloId, int $anio, int $tolerancia, array $rangos): PiezaYaEnDeposito
    {
        $igual = $fila->modelo_id === $modeloId && abs((int) $fila->anio - $anio) <= $tolerancia;
        $codigo = null;
        foreach ($rangos as $rango) {
            if ($fila->modelo_id === $rango['modelo_id'] && $fila->anio >= $rango['anio_desde'] && $fila->anio <= $rango['anio_hasta']) {
                $codigo = $rango['codigo'];
                break;
            }
        }

        return new PiezaYaEnDeposito(
            uuid: $fila->pieza_uuid,
            rp: $fila->rp,
            oblea: $fila->oblea_numero,
            marca: $fila->marca,
            modelo: $fila->modelo,
            version: $fila->version,
            anio: $fila->anio,
            donde: $fila->etiqueta_ubicacion,
            equivalente: ! $igual,
            codigo: $codigo,
        );
    }
}
