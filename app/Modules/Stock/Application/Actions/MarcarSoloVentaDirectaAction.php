<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Contracts\StockParametro;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Events\PiezaMovida;
use App\Shared\Parametros\Parametros;
use Illuminate\Support\Facades\DB;

/**
 * Se perdió la oblea de la pieza (§6.3): se puede vender, pero no va a estantería y queda solo para venta directa. Si ya
 * estaba en una estantería, sale de ella y queda en ese depósito, salvo que el cliente deje que vuelva (DM-17).
 */
final readonly class MarcarSoloVentaDirectaAction
{
    public function __construct(
        private HistorialDePieza $historial,
        private Parametros $parametros,
    ) {}

    public function execute(int $piezaId, ?int $actorId): void
    {
        DB::transaction(function () use ($piezaId, $actorId): void {
            $pieza = Pieza::query()->whereKey($piezaId)->lockForUpdate()->firstOrFail();
            if ($pieza->solo_venta_directa) {
                return;
            }

            $pieza->forceFill(['solo_venta_directa' => true, 'updated_by' => $actorId])->save();
            $this->historial->anotar($pieza, MaquinaPieza::VentaDirecta, null, 'oblea_perdida', $actorId, 'Se perdió su oblea: solo para venta directa');

            if ($pieza->situacion === SituacionPieza::EnEstanteria && ! $this->parametros->booleano(StockParametro::ObleaPerdidaPermiteEstanteria)) {
                $estanteriaId = $pieza->estanteria_id;
                $pieza->forceFill(['situacion' => SituacionPieza::Desarmada, 'estanteria_id' => null, 'updated_by' => $actorId])->save();
                $this->historial->anotar($pieza, MaquinaPieza::Situacion, SituacionPieza::EnEstanteria->value, SituacionPieza::Desarmada->value,
                    $actorId, 'Sin oblea no va a estantería', estanteriaDesdeId: $estanteriaId);
                event(new PiezaMovida($pieza->id, $pieza->caso_id));
            }
        });
    }
}
