<?php

declare(strict_types=1);

namespace App\Modules\Predio\Infrastructure;

use App\Modules\Predio\Application\Actions\GuardarEstructuraEnDepositoAction;
use App\Modules\Predio\Application\Actions\PartirUbicacionAction;
use App\Modules\Predio\Application\Actions\UbicarVehiculoAction;
use App\Modules\Predio\Contracts\UbicacionActual;
use App\Modules\Predio\Contracts\UbicacionDeEstructuras;
use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Shared\Exceptions\ReglaDeNegocioException;

final readonly class UbicacionDeEstructurasEloquent implements UbicacionDeEstructuras
{
    public function __construct(
        private PartirUbicacionAction $partir,
        private UbicarVehiculoAction $ubicar,
        private GuardarEstructuraEnDepositoAction $guardar,
    ) {}

    public function partir(int $casoId, array $partes, ?int $actorId): void
    {
        $this->partir->execute($casoId, $partes, $actorId);
    }

    public function ubicarEnSector(int $casoId, int $estructuraId, string $parte, string $sectorUuid, ?int $actorId, ?string $uuid = null): UbicacionActual
    {
        $sectorId = Sector::query()->where('uuid', $sectorUuid)->value('id');
        if (! is_int($sectorId)) {
            throw new ReglaDeNegocioException('sector_no_disponible', 'Ese sector ya no está disponible. Elegí otro.');
        }

        $lugar = $this->ubicar->execute($casoId, $sectorId, MotivoUbicacion::Cambio, $actorId, $uuid, estructuraId: $estructuraId, parte: $parte);

        return UbicacionActualDesdeFila::de($lugar->ubicacion->load(UbicacionActualDesdeFila::RELACIONES));
    }

    public function guardarEnDeposito(int $casoId, int $estructuraId, string $parte, int $ubicacionId, int $estanteriaId, ?int $actorId, ?string $uuid = null): UbicacionActual
    {
        $fila = $this->guardar->execute($casoId, $estructuraId, $parte, $ubicacionId, $estanteriaId, $actorId, $uuid);

        return UbicacionActualDesdeFila::de($fila->load(UbicacionActualDesdeFila::RELACIONES));
    }

    public function actuales(array $estructuraIds): array
    {
        if ($estructuraIds === []) {
            return [];
        }

        $actuales = [];
        UbicacionVehiculo::query()->vigentes()
            ->whereIn('estructura_id', array_values(array_unique($estructuraIds)))
            ->with(UbicacionActualDesdeFila::RELACIONES)
            ->get()
            ->each(function (UbicacionVehiculo $fila) use (&$actuales): void {
                $actuales[(int) $fila->estructura_id] = UbicacionActualDesdeFila::de($fila);
            });

        return $actuales;
    }

    public function guardadasPorEstanteria(array $estanteriaIds): array
    {
        if ($estanteriaIds === []) {
            return [];
        }

        /** @var array<int, int> */
        return UbicacionVehiculo::query()->vigentes()
            ->whereIn('estanteria_id', $estanteriaIds)
            ->groupBy('estanteria_id')
            ->selectRaw('estanteria_id, COUNT(*) as n')
            ->pluck('n', 'estanteria_id')
            ->map(fn (mixed $n): int => (int) $n)
            ->all();
    }
}
