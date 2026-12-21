<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Actions;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Predio\Application\Data\LugarElegido;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Enums\SituacionVehiculo;
use App\Modules\Predio\Domain\Models\Sector;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Cambiar de lugar un vehículo ya recibido (§6.2), o llevarlo de la provisoria a su sector: libera el anterior,
 * respeta el tope y deja quién y cuándo. Idempotente por el uuid del celular.
 */
final readonly class CambiarUbicacionAction
{
    public function __construct(
        private CasoLookup $casos,
        private UbicacionDeVehiculos $ubicaciones,
        private UbicarVehiculoAction $ubicar,
    ) {}

    public function execute(string $uuid, string $casoUuid, string $sectorUuid, int $actorId): LugarElegido
    {
        $caso = $this->casos->porUuid($casoUuid);
        $lugar = $caso === null ? null : $this->ubicaciones->actual($caso->id);
        if ($caso === null || $lugar === null || $lugar->situacion !== SituacionVehiculo::EnPredio->value) {
            throw new ReglaDeNegocioException('vehiculo_sin_recibir', 'Ese vehículo no está en el predio: primero hay que recibirlo.');
        }

        $sectorId = Sector::query()->where('uuid', $sectorUuid)->value('id');
        if (! is_int($sectorId)) {
            throw new ReglaDeNegocioException('sector_no_disponible', 'Ese sector ya no está disponible. Elegí otro.');
        }

        return $this->ubicar->execute($caso->id, $sectorId, MotivoUbicacion::Cambio, $actorId, $uuid);
    }
}
