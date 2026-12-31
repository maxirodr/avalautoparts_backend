<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Actions;

use App\Modules\Predio\Application\Data\LugarElegido;
use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Enums\SituacionVehiculo;
use App\Modules\Predio\Domain\Exceptions\LugarLlenoException;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Predio\Domain\Models\Zona;
use App\Modules\Predio\Domain\Rules\TopeDeLugar;
use App\Modules\Predio\Events\VehiculoUbicado;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Deja el vehículo en un sector del predio (§6.2): al recibirlo, al pasarlo de la provisoria a su sector
 * o al cambiarlo de lugar. Cierra la ubicación anterior (eso libera el lugar) y abre la nueva.
 *
 * Tope bajo concurrencia (modelo de datos §8): bloquea zona → sector (siempre en ese orden), cuenta las
 * vigentes con lectura bloqueante (una común vería la foto de antes de esperar el lock) y rechaza con
 * `sector_lleno` / `zona_llena`. La importación pasa `respetarTope: false`:
 * se ubica igual y vuelve el aviso (el tope nunca frena la carga, D-277).
 * Idempotente por el uuid del celular: un reenvío devuelve la misma ubicación.
 *
 * Con `estructuraId` ubica una parte de un vehículo partido (§6.4, D-281): cada parte ocupa su lugar y cuenta para
 * el tope como un vehículo. El vehículo partido ya no se ubica entero.
 */
final class UbicarVehiculoAction
{
    public function execute(
        int $casoId,
        int $sectorId,
        MotivoUbicacion $motivo,
        ?int $actorId,
        ?string $uuid = null,
        bool $respetarTope = true,
        ?CarbonImmutable $desde = null,
        ?int $estructuraId = null,
        ?string $parte = null,
    ): LugarElegido {
        return DB::transaction(function () use ($casoId, $sectorId, $motivo, $actorId, $uuid, $respetarTope, $desde, $estructuraId, $parte): LugarElegido {
            $zonaId = Sector::query()->whereKey($sectorId)->value('zona_id');
            $zona = Zona::query()->whereKey($zonaId)->lockForUpdate()->first();
            $sector = Sector::query()->whereKey($sectorId)->lockForUpdate()->first();

            if ($uuid !== null) {
                $reenvio = UbicacionVehiculo::query()->where('uuid', $uuid)->lockForUpdate()->first();
                if ($reenvio !== null) {
                    return new LugarElegido($reenvio, nueva: false);
                }
            }

            if ($zona === null || $sector === null || ! $zona->activo || ! $sector->activo) {
                throw new ReglaDeNegocioException('sector_no_disponible', 'Ese sector ya no está disponible. Elegí otro.');
            }

            if ($estructuraId === null && UbicacionVehiculo::query()->vigentes()->where('caso_id', $casoId)->whereNotNull('estructura_id')->exists()) {
                throw new ReglaDeNegocioException('vehiculo_partido', 'Ese vehículo está partido en chasis y cabina: cada parte se ubica por separado, desde el depósito.');
            }

            $vigente = UbicacionVehiculo::query()->vigentes()
                ->where('caso_id', $casoId)
                ->when($estructuraId === null, fn ($q) => $q->whereNull('estructura_id'), fn ($q) => $q->where('estructura_id', $estructuraId))
                ->lockForUpdate()->first();

            if ($vigente !== null && $vigente->sector_id === $sector->id) {
                return new LugarElegido($vigente, nueva: false);
            }

            $exceso = TopeDeLugar::excedido(
                $sector->tope,
                $this->ocupadosEnSector($sector->id),
                $sector->es_provisorio,
                $zona->tope,
                $this->ocupadosEnZona($zona->id),
            );

            $lugar = $sector->etiqueta($zona->letra);
            if ($exceso !== null && $respetarTope) {
                throw LugarLlenoException::por($exceso, $exceso === TopeDeLugar::ZONA_LLENA ? $zona->letra : $lugar);
            }

            $ahora = CarbonImmutable::now();
            if ($vigente !== null) {
                $vigente->forceFill([
                    'retirado_at' => $ahora,
                    'retirado_por' => $actorId,
                    'motivo_retiro' => $motivo,
                    'updated_by' => $actorId,
                ])->save();
            }

            $nueva = UbicacionVehiculo::query()->create(array_filter([
                'uuid' => $uuid,
                'caso_id' => $casoId,
                'estructura_id' => $estructuraId,
                'parte' => $estructuraId === null ? null : $parte,
                'situacion' => SituacionVehiculo::EnPredio,
                'ubicacion_id' => $zona->ubicacion_id,
                'sector_id' => $sector->id,
                'motivo' => $motivo,
                'desde_at' => $desde ?? $ahora,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ], fn (mixed $valor): bool => $valor !== null));

            event(new VehiculoUbicado($casoId, $nueva->uuid, $motivo->value, $vigente === null, $actorId));

            $aviso = match ($exceso) {
                null => null,
                TopeDeLugar::ZONA_LLENA => "La zona {$zona->letra} quedó por encima de su tope.",
                default => "El sector {$lugar} quedó por encima de su tope.",
            };

            return new LugarElegido($nueva, nueva: true, avisoTope: $aviso);
        }, attempts: 3);
    }

    private function ocupadosEnSector(int $sectorId): int
    {
        return UbicacionVehiculo::query()->vigentes()->where('sector_id', $sectorId)->sharedLock()->count();
    }

    /** La provisoria es un lugar de paso: no cuenta para el tope de la zona. */
    private function ocupadosEnZona(int $zonaId): int
    {
        return UbicacionVehiculo::query()->vigentes()
            ->whereIn('sector_id', Sector::query()->select('id')->where('zona_id', $zonaId)->where('es_provisorio', false))
            ->sharedLock()->count();
    }
}
