<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use Illuminate\Support\Facades\DB;

/** Se perdió la oblea de la pieza (§6.3): se puede vender, pero queda en el vehículo y no va a estantería. */
final readonly class MarcarSoloVentaDirectaAction
{
    public function __construct(private HistorialDePieza $historial) {}

    public function execute(int $piezaId, ?int $actorId): void
    {
        DB::transaction(function () use ($piezaId, $actorId): void {
            $pieza = Pieza::query()->whereKey($piezaId)->lockForUpdate()->firstOrFail();
            if ($pieza->solo_venta_directa) {
                return;
            }

            $pieza->forceFill(['solo_venta_directa' => true, 'updated_by' => $actorId])->save();
            $this->historial->anotar($pieza, MaquinaPieza::VentaDirecta, null, 'oblea_perdida', $actorId, 'Se perdió su oblea: solo para venta directa');
        });
    }
}
