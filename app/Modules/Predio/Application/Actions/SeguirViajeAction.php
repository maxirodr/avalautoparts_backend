<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Actions;

use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Enums\SituacionVehiculo;
use App\Modules\Predio\Domain\Enums\TipoUbicacion;
use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Predio\Events\VehiculoUbicado;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Sigue al vehículo que ya estaba parado en un lugar nuestro cuando vuelve a viajar (§6.1, §6.4). Su zona y su sector
 * quedan libres recién con la salida real: marcarlo para compactar no libera nada.
 */
final class SeguirViajeAction
{
    public function salio(int $casoId, string $origenUuid, CarbonImmutable $cuando, ?int $actorId): void
    {
        DB::transaction(function () use ($casoId, $origenUuid, $cuando, $actorId): void {
            $vigente = $this->vigente($casoId);

            // Una salida vieja cargada tarde (de otro lugar, o de antes de recibirlo) no lo saca de donde está hoy.
            if ($vigente === null
                || $vigente->situacion === SituacionVehiculo::EnTransito
                || $vigente->ubicacion?->uuid !== $origenUuid
                || $cuando->setTimezone(CalendarioHabil::ZONA_HORARIA)->endOfDay()->lessThan($vigente->desde_at)) {
                return;
            }

            $this->pasarA($vigente, SituacionVehiculo::EnTransito, null, $cuando->max($vigente->desde_at), $actorId);
        });
    }

    /** Al predio lo hace entrar la recepción, que es la que elige el sector; acá solo los depósitos de terceros. */
    public function llego(int $casoId, string $destinoUuid, CarbonImmutable $cuando, ?int $actorId): void
    {
        DB::transaction(function () use ($casoId, $destinoUuid, $cuando, $actorId): void {
            $vigente = $this->vigente($casoId);
            $destino = Ubicacion::query()->where('uuid', $destinoUuid)->first();

            if ($vigente?->situacion !== SituacionVehiculo::EnTransito || $destino?->tipo !== TipoUbicacion::DepositoTercero) {
                return;
            }

            $this->pasarA($vigente, SituacionVehiculo::EnDepositoTercero, $destino->id, $cuando->max($vigente->desde_at), $actorId);
        });
    }

    private function vigente(int $casoId): ?UbicacionVehiculo
    {
        return UbicacionVehiculo::query()->vigentes()
            ->where('caso_id', $casoId)->whereNull('estructura_id')
            ->lockForUpdate()->first();
    }

    private function pasarA(UbicacionVehiculo $vigente, SituacionVehiculo $situacion, ?int $ubicacionId, CarbonImmutable $cuando, ?int $actorId): void
    {
        $vigente->forceFill([
            'retirado_at' => $cuando,
            'retirado_por' => $actorId,
            'motivo_retiro' => MotivoUbicacion::Traslado,
            'updated_by' => $actorId,
        ])->save();

        $nueva = UbicacionVehiculo::query()->create([
            'caso_id' => $vigente->caso_id,
            'situacion' => $situacion,
            'ubicacion_id' => $ubicacionId,
            'motivo' => MotivoUbicacion::Traslado,
            'desde_at' => $cuando,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        event(new VehiculoUbicado($vigente->caso_id, $nueva->uuid, MotivoUbicacion::Traslado->value, false, $actorId));
    }
}
