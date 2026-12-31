<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Actions;

use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Enums\SituacionVehiculo;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Predio\Events\VehiculoUbicado;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Una parte del vehículo partido pasa a ocupar un lugar del depósito de autopartes (§6.4, D-288: «una estructura
 * independiente que ocupa un espacio físico dentro del depósito, con su ubicación»). Cierra la ubicación anterior
 * de esa parte, que es lo que libera su lugar, y abre la nueva. Idempotente por el uuid del celular y por el lugar.
 */
final class GuardarEstructuraEnDepositoAction
{
    public function execute(int $casoId, int $estructuraId, string $parte, int $ubicacionId, int $estanteriaId, ?int $actorId, ?string $uuid = null): UbicacionVehiculo
    {
        return DB::transaction(function () use ($casoId, $estructuraId, $parte, $ubicacionId, $estanteriaId, $actorId, $uuid): UbicacionVehiculo {
            if ($uuid !== null) {
                $reenvio = UbicacionVehiculo::query()->where('uuid', $uuid)->lockForUpdate()->first();
                if ($reenvio !== null) {
                    return $reenvio;
                }
            }

            $vigente = UbicacionVehiculo::query()->vigentes()
                ->where('caso_id', $casoId)->where('estructura_id', $estructuraId)
                ->lockForUpdate()->first();
            if ($vigente !== null && $vigente->estanteria_id === $estanteriaId) {
                return $vigente;
            }

            $ahora = CarbonImmutable::now();
            $vigente?->forceFill([
                'retirado_at' => $ahora,
                'retirado_por' => $actorId,
                'motivo_retiro' => MotivoUbicacion::Cambio,
                'updated_by' => $actorId,
            ])->save();

            $nueva = UbicacionVehiculo::query()->create(array_filter([
                'uuid' => $uuid,
                'caso_id' => $casoId,
                'estructura_id' => $estructuraId,
                'parte' => $parte,
                'situacion' => SituacionVehiculo::EnDepositoAutopartes,
                'ubicacion_id' => $ubicacionId,
                'estanteria_id' => $estanteriaId,
                'motivo' => MotivoUbicacion::Cambio,
                'desde_at' => $ahora,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ], fn (mixed $valor): bool => $valor !== null));

            event(new VehiculoUbicado($casoId, $nueva->uuid, MotivoUbicacion::Cambio->value, $vigente === null, $actorId));

            return $nueva;
        }, attempts: 3);
    }
}
