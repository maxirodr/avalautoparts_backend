<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Actions;

use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Predio\Events\VehiculoRetirado;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Registra que el vehículo salió del predio (§6.1, §6.4): cierra su ubicación vigente con el motivo «retiro» y recién
 * ahí su zona y su sector quedan libres. No abre ninguna ubicación nueva: el vehículo ya no está. Del vehículo partido
 * se retira una parte por vez. Repetirlo no cambia nada.
 */
final class RetirarVehiculoAction
{
    /** @return UbicacionVehiculo|null la ubicación que se cerró; null si ya no figuraba en ningún lugar */
    public function execute(int $casoId, ?int $estructuraId, ?int $actorId): ?UbicacionVehiculo
    {
        return DB::transaction(function () use ($casoId, $estructuraId, $actorId): ?UbicacionVehiculo {
            $vigente = UbicacionVehiculo::query()->vigentes()
                ->where('caso_id', $casoId)
                ->when($estructuraId === null, fn ($q) => $q->whereNull('estructura_id'), fn ($q) => $q->where('estructura_id', $estructuraId))
                ->lockForUpdate()->first();
            if ($vigente === null) {
                return null;
            }

            $vigente->forceFill([
                'retirado_at' => CarbonImmutable::now(),
                'retirado_por' => $actorId,
                'motivo_retiro' => MotivoUbicacion::Retiro,
                'updated_by' => $actorId,
            ])->save();

            event(new VehiculoRetirado($casoId, $estructuraId, $actorId));

            return $vigente;
        }, attempts: 3);
    }
}
