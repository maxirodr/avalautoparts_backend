<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Queries;

use App\Modules\Casos\Domain\Enums\EstadoTraslado;
use App\Modules\Casos\Domain\Models\Batea;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\TramoTraslado;
use App\Modules\Casos\Domain\Models\Traslado;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lo que Casos aporta a la pantalla de logística (§6.1): los traslados, las bateas y dónde está parado cada vehículo.
 * Los lugares libres y la posición dentro del predio los da Predio; la pantalla junta las dos fuentes.
 */
final readonly class LogisticaQuery
{
    public function __construct(private BandejaDeCasosQuery $bandeja) {}

    /**
     * @param  list<string>  $estados
     * @return Builder<Traslado>
     */
    public function traslados(array $estados): Builder
    {
        return Traslado::query()
            ->with(['caso.vehiculo.marca', 'caso.vehiculo.modelo', 'tramos.transporte', 'tramos.batea', 'responsable'])
            ->whereIn('estado', $estados === [] ? EstadoTraslado::abiertos() : $estados)
            ->orderByDesc('numero_orden');
    }

    /** @return Builder<Batea> sin terminar, salvo que se pidan todas */
    public function bateas(bool $todas): Builder
    {
        return $this->conSuCarga(Batea::query())
            ->when(! $todas, static fn (Builder $q): Builder => $q->whereNull('llegada_at')->whereNull('cancelado_at'))
            ->orderByDesc('numero');
    }

    public function batea(string $uuid): Batea
    {
        return $this->conSuCarga(Batea::query())->where('uuid', $uuid)->firstOrFail();
    }

    public function traslado(string $uuid): Traslado
    {
        return Traslado::query()
            ->with(['caso.vehiculo.marca', 'caso.vehiculo.modelo', 'tramos.transporte', 'tramos.batea', 'responsable'])
            ->where('uuid', $uuid)->firstOrFail();
    }

    /**
     * Los vehículos en curso con su último movimiento, para elegir cuáles viajan y ver cuáles están parados en un lugar.
     *
     * @return Builder<Caso>
     */
    public function vehiculos(?string $buscar, ?string $ubicacion): Builder
    {
        return $this->bandeja->consulta(['buscar' => $buscar])
            ->with(['tramos'])
            ->when($ubicacion !== null, static fn (Builder $q): Builder => $q->where(static fn (Builder $q): Builder => $q->whereIn('casos.id', TramoTraslado::query()
                ->join('traslados', 'traslados.id', '=', 'tramos_traslado.traslado_id')
                ->where('tramos_traslado.destino_ubicacion_uuid', $ubicacion)
                ->whereNotNull('tramos_traslado.llegada_at')
                // Sigue ahí: ningún tramo posterior del caso salió todavía.
                ->whereNotExists(static fn ($posterior) => $posterior->from('tramos_traslado as t2')
                    ->join('traslados as v2', 'v2.id', '=', 't2.traslado_id')
                    ->whereColumn('v2.caso_id', 'traslados.caso_id')
                    ->whereColumn('t2.id', '>', 'tramos_traslado.id')
                    ->whereNotNull('t2.salida_at'))
                ->select('traslados.caso_id'))
                // Todavía no viajó: sigue donde se cargó en el alta.
                ->orWhere(static fn (Builder $q): Builder => $q->where('casos.ubicacion_inicial_uuid', $ubicacion)
                    ->whereDoesntHave('tramos', static fn (Builder $t): Builder => $t->whereNotNull('tramos_traslado.salida_at')))));
    }

    /**
     * @param  Builder<Batea>  $query
     * @return Builder<Batea>
     */
    private function conSuCarga(Builder $query): Builder
    {
        return $query->with(['transporte', 'responsable', 'tramos.traslado.caso.vehiculo.marca', 'tramos.traslado.caso.vehiculo.modelo']);
    }
}
