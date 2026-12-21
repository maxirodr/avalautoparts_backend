<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use Illuminate\Support\Facades\DB;

/**
 * El ente finalizó la baja (§6.3): las piezas que autorizó quedan habilitadas para la venta. La que no figura en su
 * planilla no tiene oblea y sigue pendiente. Repetirlo no cambia nada.
 */
final readonly class HabilitarPiezasAction
{
    public function __construct(private HistorialDePieza $historial) {}

    public function execute(int $casoId, ?int $actorId): void
    {
        DB::transaction(function () use ($casoId, $actorId): void {
            $piezas = Pieza::query()->where('caso_id', $casoId)
                ->where('habilitacion', HabilitacionPieza::Autorizada)
                ->orderBy('id')->lockForUpdate()->get();

            foreach ($piezas as $pieza) {
                $pieza->forceFill(['habilitacion' => HabilitacionPieza::Habilitada, 'updated_by' => $actorId])->save();
                $this->historial->anotar($pieza, MaquinaPieza::Habilitacion, HabilitacionPieza::Autorizada->value, HabilitacionPieza::Habilitada->value, $actorId, 'El ente finalizó el trámite');
            }
        });
    }
}
