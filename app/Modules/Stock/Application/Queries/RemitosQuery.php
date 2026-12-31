<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Models\User;
use App\Modules\Stock\Application\Services\FilasDelDeposito;
use App\Modules\Stock\Application\Services\LugarDePieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\EstadoRemito;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\RemitoInterno;
use App\Modules\Stock\Domain\Models\RemitoInternoLinea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** El movimiento entre sucursales (§6.4, C.4): los remitos que salen y los que llegan, y qué se puede mandar. */
final readonly class RemitosQuery
{
    /** Tope técnico de la lista para elegir: más que eso se busca por el RP del vehículo. */
    private const int MAXIMO_PARA_ELEGIR = 100;

    public function __construct(
        private LugarDePieza $lugares,
        private FilasDelDeposito $filas,
    ) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function listado(?string $direccion, ?int $ubicacionId, int $porPagina): LengthAwarePaginator
    {
        $pagina = RemitoInterno::query()->withCount('lineas')
            ->when($ubicacionId !== null && $direccion === 'salen', fn (Builder $q): Builder => $q->where('origen_ubicacion_id', $ubicacionId))
            ->when($ubicacionId !== null && $direccion === 'llegan', fn (Builder $q): Builder => $q->where('destino_ubicacion_id', $ubicacionId)->where('estado', '!=', EstadoRemito::Armado))
            ->orderByRaw("estado = 'armado' DESC")->orderByDesc('id')->paginate($porPagina);

        return $pagina->setCollection($pagina->getCollection()->map(fn (RemitoInterno $r): array => $this->cabecera($r)));
    }

    /** @return array<string, mixed> */
    public function detalle(RemitoInterno $remito): array
    {
        $lineas = RemitoInternoLinea::query()->with('pieza.estanteria')->where('remito_interno_id', $remito->id)->orderBy('id')->get();
        $filas = collect($this->filas->de($lineas->map(fn (RemitoInternoLinea $l): Pieza => $l->pieza)->values()))->keyBy('uuid');
        $personas = User::query()->whereKey(array_filter([$remito->despachado_por, $remito->recibido_por]))->pluck('name', 'id');

        return [
            ...$this->cabecera($remito->loadCount('lineas')),
            'despacha' => $remito->despachado_por === null ? null : ($personas[$remito->despachado_por] ?? null),
            'recibe' => $remito->recibido_por === null ? null : ($personas[$remito->recibido_por] ?? null),
            'lineas' => $lineas->map(function (RemitoInternoLinea $l) use ($filas): array {
                $fila = $filas->get($l->pieza->uuid) ?? [];

                return [
                    'pieza_uuid' => $l->pieza->uuid,
                    'nombre' => $l->descripcion ?? ($fila['nombre'] ?? 'Pieza'),
                    'rp' => $l->rp,
                    'vehiculo' => $fila['vehiculo'] ?? null,
                    'identificacion' => $l->oblea_numero ?? ($fila['identificacion'] ?? $l->pieza->identificacionSinOblea()),
                    'con_documentacion' => $l->pieza->con_documentacion,
                    'estado_conservacion' => $l->estado_conservacion ?? $l->pieza->estado_conservacion?->value,
                    'origen_texto' => $l->origen_texto ?? $this->lugares->texto($l->pieza),
                    'recibida' => $l->recibida,
                    'diferencia_motivo' => $l->diferencia_motivo,
                ];
            })->all(),
        ];
    }

    /**
     * Las piezas que están en ese lugar y se pueden mandar: en una estantería de ahí, o desarmadas ahí, sin otro remito
     * abierto.
     *
     * @return list<array<string, mixed>>
     */
    public function paraMover(int $origenId, ?int $rp): array
    {
        $enViaje = RemitoInternoLinea::query()->select('pieza_id')
            ->whereIn('remito_interno_id', RemitoInterno::query()->select('id')->whereIn('estado', [EstadoRemito::Armado, EstadoRemito::Despachado]));

        $piezas = Pieza::query()->with('estanteria')
            ->where('estado_comercial', '!=', EstadoComercialPieza::Vendida)
            ->whereNotIn('id', $enViaje)
            ->when($rp !== null, fn (Builder $q): Builder => $q->where('rp', $rp))
            ->where(fn (Builder $q): Builder => $q
                ->where(fn (Builder $q): Builder => $q->where('situacion', SituacionPieza::Desarmada)->where('ubicacion_id', $origenId))
                ->orWhere(fn (Builder $q): Builder => $q->where('situacion', SituacionPieza::EnEstanteria)
                    ->whereIn('estanteria_id', Estanteria::query()->select('id')->where('ubicacion_id', $origenId))))
            ->orderBy('rp')->orderBy('id')->limit(self::MAXIMO_PARA_ELEGIR)->get();

        return $this->filas->de($piezas);
    }

    /** @return array<string, mixed> */
    private function cabecera(RemitoInterno $remito): array
    {
        return [
            'uuid' => $remito->uuid,
            'numero' => $remito->numero,
            'etiqueta' => $remito->etiqueta(),
            'estado' => $remito->estado->value,
            'fecha' => ($remito->despachado_at ?? $remito->created_at)->toIso8601String(),
            'origen' => $this->lugares->nombre($remito->origen_ubicacion_id),
            'destino' => $this->lugares->nombre($remito->destino_ubicacion_id),
            'piezas' => (int) $remito->getAttribute('lineas_count'),
            'origen_uuid' => $this->lugares->uuid($remito->origen_ubicacion_id),
            'destino_uuid' => $this->lugares->uuid($remito->destino_ubicacion_id),
            'despachado_at' => $remito->despachado_at?->toIso8601String(),
            'recibido_at' => $remito->recibido_at?->toIso8601String(),
        ];
    }
}
