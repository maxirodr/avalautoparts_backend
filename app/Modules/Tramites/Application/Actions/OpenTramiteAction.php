<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Tramites\Application\Services\CambioDeEstadoTramite;
use App\Modules\Tramites\Application\Services\ListaDePiezas;
use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\Tramite;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Con el alta del caso nace su trámite ante el ente, si es 04D o IPV (§6.3): en rojo y con las piezas recuperables
 * que administración ya pidió en el alta. Repetirlo devuelve el que ya existe.
 */
final readonly class OpenTramiteAction
{
    public function __construct(
        private CambioDeEstadoTramite $estados,
        private ListaDePiezas $lista,
    ) {}

    /** @param  list<PiezaPedidaData>  $pedidas */
    public function execute(int $casoId, ?string $tipoCaso, array $pedidas, ?int $actorId): ?Tramite
    {
        $circuito = CircuitoBaja::delTipoDeCaso($tipoCaso);

        return $circuito === null ? null : $this->conCircuito($casoId, $circuito, $pedidas, $actorId);
    }

    /** @param  list<PiezaPedidaData>  $pedidas */
    public function conCircuito(int $casoId, CircuitoBaja $circuito, array $pedidas, ?int $actorId): Tramite
    {
        return DB::transaction(function () use ($casoId, $circuito, $pedidas, $actorId): Tramite {
            $existente = Tramite::query()->where('caso_id', $casoId)->lockForUpdate()->first();
            if ($existente !== null) {
                return $existente;
            }

            $tramite = Tramite::query()->create([
                'caso_id' => $casoId,
                'circuito' => $circuito,
                'estado' => TramiteEstado::Armando,
                'estado_desde_at' => CarbonImmutable::now(),
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ])->refresh();
            $this->estados->nacio($tramite, $actorId);

            $recuperables = array_filter($pedidas, static fn (PiezaPedidaData $p): bool => $p->recuperable);
            $piezas = PiezaCatalogo::query()
                ->whereIn('uuid', array_map(static fn (PiezaPedidaData $p): string => $p->piezaCatalogoUuid, $recuperables))
                ->orderBy('codigo_oficial')->get();
            foreach ($piezas as $pieza) {
                $this->lista->agregar($tramite, $pieza, null, $actorId);
            }

            return $tramite;
        });
    }
}
