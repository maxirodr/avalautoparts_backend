<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Data\RevisionDePieza;
use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Events\PiezaConfirmada;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Una tanda de confirmación sobre un vehículo (§10, §6.2): las sugeridas pasan a confirmadas o descartadas, con quién
 * y cuándo. Reenviar la misma tanda no hace nada. Lo que otra persona ya resolvió distinto no se pisa: corregir el
 * stock de una pieza confirmada pide la aprobación de un superior (§6.4).
 */
final readonly class ConfirmarPiezasAction
{
    public function __construct(private HistorialDePieza $historial) {}

    /**
     * @param  list<RevisionDePieza>  $revisiones
     * @param  string|null  $referenciaTipo  de dónde salió, si no fue una persona mirando el vehículo (la planilla del buscador)
     * @return int cuántas cambiaron
     */
    public function execute(int $casoId, array $revisiones, ?int $actorId, ?string $referenciaTipo = null, ?string $referenciaId = null): int
    {
        return DB::transaction(function () use ($casoId, $revisiones, $actorId, $referenciaTipo, $referenciaId): int {
            $piezas = Pieza::query()
                ->where('caso_id', $casoId)
                ->whereIn('uuid', array_map(fn (RevisionDePieza $r): string => $r->piezaUuid, $revisiones))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('uuid');

            $cambios = 0;
            foreach ($revisiones as $revision) {
                $pieza = $piezas->get($revision->piezaUuid)
                    ?? throw new ReglaDeNegocioException('pieza_de_otro_vehiculo', 'Una de las piezas no es de este vehículo. Volvé a abrirlo.');
                $cambios += $this->revisar($pieza, $revision, $actorId, $referenciaTipo, $referenciaId) ? 1 : 0;
            }

            return $cambios;
        }, attempts: 3);
    }

    private function revisar(Pieza $pieza, RevisionDePieza $revision, ?int $actorId, ?string $referenciaTipo, ?string $referenciaId): bool
    {
        if ($pieza->confirmacion === $revision->resultado) {
            return false;
        }

        if ($pieza->confirmacion !== ConfirmacionPieza::Sugerida) {
            throw new ReglaDeNegocioException('pieza_ya_revisada', 'Otra persona ya revisó una de estas piezas. Volvé a abrir el vehículo.');
        }

        $pieza->forceFill([
            'confirmacion' => $revision->resultado,
            'confirmada_at' => CarbonImmutable::now(),
            'confirmada_por' => $actorId,
            'estado_conservacion' => $revision->estadoConservacion ?? $pieza->estado_conservacion,
            'observacion' => $revision->observacion ?? $pieza->observacion,
            'updated_by' => $actorId,
        ])->save();

        $this->historial->anotar($pieza, MaquinaPieza::Confirmacion, ConfirmacionPieza::Sugerida->value, $revision->resultado->value, $actorId, $revision->observacion, $referenciaTipo, $referenciaId);

        event(new PiezaConfirmada($pieza->id, $pieza->caso_id, $revision->resultado->value, $actorId));

        return true;
    }
}
