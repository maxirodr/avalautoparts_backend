<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Listeners;

use App\Modules\Ordenes\Events\OrdenDesarmeCompletada;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Stock\Infrastructure\Jobs\ProyectarMostradorJob;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;

/**
 * La orden quedó lista: la pieza salió del vehículo (§6.5) y queda desarmada donde estaba el auto, con la orden en
 * su historia («qué pieza salió de qué vehículo»). En la misma transacción que la orden: si no se puede, nada cambia.
 */
final class SacarPiezaDelVehiculo
{
    public const string REFERENCIA = 'orden_desarme';

    public function handle(OrdenDesarmeCompletada $evento): void
    {
        $pieza = Pieza::query()->whereKey($evento->piezaId)->lockForUpdate()->firstOrFail();

        if ($pieza->situacion !== SituacionPieza::Puesta) {
            throw new ReglaDeNegocioException('pieza_no_esta_en_el_vehiculo', 'Esa pieza ya no figura puesta en el vehículo. Avisale a supervisión.');
        }

        $pieza->forceFill([
            'situacion' => SituacionPieza::Desarmada,
            'ubicacion_id' => $evento->ubicacionId,
            'estructura_id' => null,
            'updated_by' => $evento->actorId,
        ])->save();

        PiezaHistorial::query()->create([
            'pieza_id' => $pieza->id,
            'maquina' => MaquinaPieza::Situacion,
            'desde' => SituacionPieza::Puesta->value,
            'hacia' => SituacionPieza::Desarmada->value,
            'ubicacion_hacia_id' => $evento->ubicacionId,
            'referencia_tipo' => self::REFERENCIA,
            'referencia_id' => $evento->ordenUuid,
            'created_at' => CarbonImmutable::now(),
            'created_by' => $evento->actorId,
        ]);

        dispatch(ProyectarMostradorJob::deLaPieza($pieza->id));
    }
}
