<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Queries;

use App\Modules\Tramites\Contracts\TramitesParametro;
use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\OrigenOblea;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Models\CompraObleas;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramitePieza;
use App\Shared\Parametros\Parametros;
use Carbon\CarbonImmutable;

/**
 * Cuántas obleas compraron, cuántas asignaron y cuántas quedan (§6.3), y si alcanza. Las que emite el ente con cada
 * 04D no cuentan: nunca estuvieron en el stock.
 */
final readonly class StockDeObleasQuery
{
    public function __construct(private Parametros $parametros) {}

    /** @return array<string, mixed> */
    public function resumen(): array
    {
        $compras = CompraObleas::query()->selectRaw('tipo, SUM(cantidad_comprada) AS compradas, SUM(cantidad_llegada) AS llegadas')->groupBy('tipo')->toBase()->get()->keyBy('tipo');
        $obleas = Oblea::query()->where('origen', '<>', OrigenOblea::EmitidaPorBaja)
            ->selectRaw('tipo, estado, COUNT(*) AS cuantas')->groupBy('tipo', 'estado')->toBase()->get();
        $cuantas = static fn (TipoOblea $tipo, ObleaEstado ...$estados): int => (int) $obleas->where('tipo', $tipo->value)
            ->whereIn('estado', array_map(static fn (ObleaEstado $e): string => $e->value, $estados))->sum('cuantas');

        $porTipo = [];
        foreach (TipoOblea::cases() as $tipo) {
            $porTipo[$tipo->value] = [
                'compradas' => (int) ($compras->get($tipo->value)->compradas ?? 0),
                'llegadas' => (int) ($compras->get($tipo->value)->llegadas ?? 0),
                'asignadas' => $cuantas($tipo, ObleaEstado::Asignada, ObleaEstado::Reemplazada),
                'dadas_de_baja' => $cuantas($tipo, ObleaEstado::DadaDeBaja, ObleaEstado::Denunciada),
                'disponibles' => $cuantas($tipo, ObleaEstado::Disponible),
            ];
        }

        return ['por_tipo' => $porTipo, 'reposicion' => $this->reposicion()];
    }

    /**
     * El nivel se calcula solo: vehículos IPV y 04D que ingresaron por mes, por las piezas que se piden por vehículo.
     *
     * @return array{disponibles: int, nivel: int, reponer: bool, meses: int, vehiculos_por_mes: float, piezas_por_vehiculo: float}
     */
    public function reposicion(): array
    {
        $meses = max(1, $this->parametros->entero(TramitesParametro::ObleasMesesPromedioReposicion));
        $ingresados = Tramite::query()->whereNull('caso_anulado_at')->where('created_at', '>=', CarbonImmutable::now()->subMonthsNoOverflow($meses));
        $vehiculos = (clone $ingresados)->count();
        $piezas = TramitePieza::query()->where('recuperable', true)->whereIn('tramite_id', (clone $ingresados)->select('id'))->count();
        $disponibles = Oblea::query()->where('estado', ObleaEstado::Disponible)->count();
        // (vehículos / meses) × (piezas / vehículos) = piezas / meses: sin redondear en el medio.
        $nivel = (int) ceil($piezas / $meses);

        return [
            'disponibles' => $disponibles,
            'nivel' => $nivel,
            'reponer' => $disponibles < $nivel,
            'meses' => $meses,
            'vehiculos_por_mes' => round($vehiculos / $meses, 1),
            'piezas_por_vehiculo' => $vehiculos === 0 ? 0.0 : round($piezas / $vehiculos, 1),
        ];
    }
}
