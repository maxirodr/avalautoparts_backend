<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Stock\Application\Data\UnidadACompactar;
use App\Modules\Stock\Contracts\PiezaParaDesarmar;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Enums\EstadoFaltante;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\OrigenFaltante;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Compactacion;
use App\Modules\Stock\Domain\Models\Faltante;
use App\Modules\Stock\Domain\Models\Pieza;
use Illuminate\Database\Eloquent\Collection;

/** Lo que Ordenes lee del stock para pedir y encaminar un desarme (§6.5). Solo lectura. */
final class PiezasParaDesarmarPorEloquent implements PiezasParaDesarmar
{
    public function porUuid(string $uuid): ?PiezaParaDesarmar
    {
        $pieza = Pieza::query()->where('uuid', $uuid)->first();

        return $pieza === null ? null : $this->dato($pieza, $this->conAjustePendiente([$pieza->id]), $this->marcadoParaCompactar([$pieza->caso_id]));
    }

    public function porIds(array $piezaIds): array
    {
        if ($piezaIds === []) {
            return [];
        }

        $piezas = Pieza::query()->whereIn('id', $piezaIds)->get();
        $esperando = $this->conAjustePendiente($this->ids($piezas));
        $marcado = $this->marcadoParaCompactar($piezas->pluck('caso_id')->all());

        return $piezas->mapWithKeys(fn (Pieza $pieza): array => [$pieza->id => $this->dato($pieza, $esperando, $marcado)])->all();
    }

    public function puestasDelVehiculo(int $casoId): array
    {
        $piezas = Pieza::query()
            ->where('caso_id', $casoId)
            ->where('situacion', SituacionPieza::Puesta->value)
            ->where('confirmacion', '<>', ConfirmacionPieza::Descartada->value)
            ->orderBy('pieza_catalogo_id')->orderBy('id')
            ->get();
        $esperando = $this->conAjustePendiente($this->ids($piezas));
        $marcado = $this->marcadoParaCompactar([$casoId]);

        return array_values($piezas->map(fn (Pieza $pieza): PiezaParaDesarmar => $this->dato($pieza, $esperando, $marcado))->all());
    }

    /**
     * @param  Collection<int, Pieza>  $piezas
     * @return list<int>
     */
    private function ids(Collection $piezas): array
    {
        return array_values($piezas->map(fn (Pieza $pieza): int => $pieza->id)->all());
    }

    /**
     * Las que el rechazo de una orden dejó en el control de faltantes y siguen esperando a un superior (§6.4). Cuando
     * el superior resuelve, la diferencia se cierra y dejan de figurar acá.
     *
     * @param  list<int>  $piezaIds
     * @return array<int, true>
     */
    private function conAjustePendiente(array $piezaIds): array
    {
        if ($piezaIds === []) {
            return [];
        }

        $ids = Faltante::query()->whereIn('pieza_id', $piezaIds)
            ->where('origen', OrigenFaltante::RechazoOrden->value)
            ->where('estado', EstadoFaltante::EsperandoAprobacion->value)
            ->pluck('pieza_id')->map(fn (mixed $id): int => (int) $id)->all();

        return array_fill_keys($ids, true);
    }

    /**
     * Lo que ya está marcado listo para compactar (§6.4): el vehículo entero o una de sus partes.
     *
     * @param  array<array-key, int|null>  $casoIds
     * @return array<string, true> por `caso:parte` (parte 0 = el vehículo entero)
     */
    private function marcadoParaCompactar(array $casoIds): array
    {
        $casoIds = array_values(array_unique(array_filter($casoIds, is_int(...))));
        if ($casoIds === []) {
            return [];
        }

        return array_fill_keys(
            Compactacion::query()->whereIn('caso_id', $casoIds)->where('estado', EstadoCompactacion::Marcada->value)->get()
                ->map(static fn (Compactacion $c): string => UnidadACompactar::claveDe($c->caso_id, $c->estructura_id))->all(),
            true,
        );
    }

    /**
     * @param  array<int, true>  $esperando
     * @param  array<string, true>  $marcado
     */
    private function dato(Pieza $pieza, array $esperando, array $marcado): PiezaParaDesarmar
    {
        return new PiezaParaDesarmar(
            id: $pieza->id,
            uuid: $pieza->uuid,
            casoId: $pieza->caso_id,
            rp: $pieza->rp,
            piezaCatalogoId: $pieza->pieza_catalogo_id,
            situacion: $pieza->situacion->value,
            confirmacion: $pieza->confirmacion->value,
            estadoComercial: $pieza->estado_comercial->value,
            conDocumentacion: $pieza->con_documentacion,
            habilitada: ! $pieza->con_documentacion || $pieza->habilitacion === HabilitacionPieza::Habilitada,
            ajustePendiente: isset($esperando[$pieza->id]),
            estructuraId: $pieza->situacion === SituacionPieza::Puesta ? $pieza->estructura_id : null,
            paraCompactar: $pieza->caso_id !== null && $pieza->situacion === SituacionPieza::Puesta
                && (isset($marcado[UnidadACompactar::claveDe($pieza->caso_id, null)]) || isset($marcado[UnidadACompactar::claveDe($pieza->caso_id, $pieza->estructura_id)])),
        );
    }
}
