<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Actions;

use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Enums\SituacionVehiculo;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Predio\Events\VehiculoUbicado;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * El vehículo se partió en chasis y cabina (§6.4, D-281; modelo de datos §8): se cierra la ubicación del vehículo
 * entero y se abre una por parte, en el mismo lugar donde estaba. De ahí en más cada parte se ubica sola.
 * Partir no pasa por el tope: las partes ya están paradas ahí. Repetirlo no cambia nada.
 */
final class PartirUbicacionAction
{
    /** @param  array<int, string>  $partes  estructura_id → `chasis` | `cabina` */
    public function execute(int $casoId, array $partes, ?int $actorId): void
    {
        DB::transaction(function () use ($casoId, $partes, $actorId): void {
            $vigentes = UbicacionVehiculo::query()->vigentes()->where('caso_id', $casoId)->lockForUpdate()->get();
            $entero = $vigentes->firstWhere('estructura_id', null);
            $yaUbicadas = $vigentes->pluck('estructura_id')->filter()->all();
            $faltan = array_diff_key($partes, array_flip($yaUbicadas));

            if ($faltan === []) {
                return;
            }
            // Si ya está partido, la parte que se suma arranca donde está la otra.
            $origen = $entero ?? $vigentes->first();
            if ($origen === null || $origen->situacion !== SituacionVehiculo::EnPredio) {
                throw new ReglaDeNegocioException('vehiculo_sin_recibir', 'Ese vehículo no está en el predio: primero hay que recibirlo.');
            }

            $ahora = CarbonImmutable::now();
            $entero?->forceFill([
                'retirado_at' => $ahora,
                'retirado_por' => $actorId,
                'motivo_retiro' => MotivoUbicacion::Particion,
                'updated_by' => $actorId,
            ])->save();

            $ultima = null;
            foreach ($faltan as $estructuraId => $parte) {
                $ultima = UbicacionVehiculo::query()->create([
                    'caso_id' => $casoId,
                    'estructura_id' => $estructuraId,
                    'parte' => $parte,
                    'situacion' => SituacionVehiculo::EnPredio,
                    'ubicacion_id' => $origen->ubicacion_id,
                    'sector_id' => $origen->sector_id,
                    'motivo' => MotivoUbicacion::Particion,
                    'desde_at' => $ahora,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);
            }

            event(new VehiculoUbicado($casoId, $ultima->uuid, MotivoUbicacion::Particion->value, false, $actorId));
        }, attempts: 3);
    }
}
