<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Predio\Contracts\UbicacionDeEstructuras;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Contracts\DesarmeDePiezas;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Stock\Events\PiezaMovida;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class DesarmeDePiezasPorEloquent implements DesarmeDePiezas
{
    public function __construct(
        private UbicacionDeVehiculos $ubicaciones,
        private UbicacionDeEstructuras $estructuras,
        private HistorialDePieza $historial,
    ) {}

    public function desarmada(string $piezaUuid, string $ordenUuid, ?int $actorId): void
    {
        DB::transaction(function () use ($piezaUuid, $ordenUuid, $actorId): void {
            $pieza = Pieza::query()->where('uuid', $piezaUuid)->lockForUpdate()->firstOrFail();
            $yaEstaba = PiezaHistorial::query()->where(['pieza_id' => $pieza->id, 'referencia_tipo' => 'orden_desarme', 'referencia_id' => $ordenUuid])->exists();
            if ($yaEstaba) {
                return;
            }
            if ($pieza->situacion !== SituacionPieza::Puesta || $pieza->confirmacion === ConfirmacionPieza::Descartada) {
                throw new ReglaDeNegocioException('pieza_no_esta_puesta', 'Esa pieza ya no está puesta en el vehículo.');
            }

            // La pieza sale de donde está lo que la tenía puesta: su parte del vehículo partido, o el vehículo (§6.4).
            $lugar = $pieza->estructura_id !== null
                ? ($this->estructuras->actuales([$pieza->estructura_id])[$pieza->estructura_id] ?? null)
                : ($pieza->caso_id === null ? null : $this->ubicaciones->actual($pieza->caso_id));
            $pieza->forceFill([
                'situacion' => SituacionPieza::Desarmada,
                'ubicacion_id' => $lugar?->ubicacionId,
                'estructura_id' => null,
                ...$pieza->confirmacion === ConfirmacionPieza::Sugerida
                    ? ['confirmacion' => ConfirmacionPieza::Confirmada, 'confirmada_at' => CarbonImmutable::now(), 'confirmada_por' => $actorId]
                    : [],
                'updated_by' => $actorId,
            ])->save();

            $this->historial->anotar($pieza, MaquinaPieza::Situacion, SituacionPieza::Puesta->value, SituacionPieza::Desarmada->value,
                $actorId, 'Salió del vehículo con su orden de desarme', 'orden_desarme', $ordenUuid);
            event(new PiezaMovida($pieza->id, $pieza->caso_id));
        });
    }
}
