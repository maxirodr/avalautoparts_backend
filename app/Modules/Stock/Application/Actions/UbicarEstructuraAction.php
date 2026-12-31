<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Predio\Contracts\UbicacionActual;
use App\Modules\Predio\Contracts\UbicacionDeEstructuras;
use App\Modules\Stock\Domain\Enums\EstadoEstructura;
use App\Modules\Stock\Domain\Enums\TipoEstanteria;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Le da su lugar a una parte del vehículo partido (§6.4, D-281: «cada parte debe poder tener su propia ubicación»):
 * un sector del predio, con su tope, o un lugar del depósito de autopartes (D-288: el chasis «ocupa un espacio físico
 * dentro del depósito»). Las piezas que tiene puestas no se tocan: están donde está ella (D-307).
 */
final readonly class UbicarEstructuraAction
{
    public function __construct(private UbicacionDeEstructuras $ubicaciones) {}

    public function enSector(EstructuraVehiculo $estructura, string $sectorUuid, int $actorId, ?string $uuid = null): UbicacionActual
    {
        return DB::transaction(function () use ($estructura, $sectorUuid, $actorId, $uuid): UbicacionActual {
            $estructura = $this->guardada($estructura);

            return $this->ubicaciones->ubicarEnSector($estructura->caso_id, $estructura->id, $estructura->tipo->value, $sectorUuid, $actorId, $uuid);
        });
    }

    public function enDeposito(EstructuraVehiculo $estructura, Estanteria $lugar, int $actorId, ?string $uuid = null): UbicacionActual
    {
        return DB::transaction(function () use ($estructura, $lugar, $actorId, $uuid): UbicacionActual {
            $estructura = $this->guardada($estructura);
            if (! $lugar->activo) {
                throw new ReglaDeNegocioException('estanteria_fuera_de_uso', 'Ese lugar del depósito no está en uso.');
            }
            if ($lugar->tipo !== TipoEstanteria::SectorDeposito) {
                throw new ReglaDeNegocioException('no_es_lugar_para_estructuras', "{$lugar->nombre} es una estantería de piezas: elegí un lugar del depósito donde entre un chasis o una cabina.");
            }

            return $this->ubicaciones->guardarEnDeposito($estructura->caso_id, $estructura->id, $estructura->tipo->value, $lugar->ubicacion_id, $lugar->id, $actorId, $uuid);
        });
    }

    private function guardada(EstructuraVehiculo $estructura): EstructuraVehiculo
    {
        $estructura = EstructuraVehiculo::query()->whereKey($estructura->id)->lockForUpdate()->sole();
        if ($estructura->estado !== EstadoEstructura::Guardada) {
            throw new ReglaDeNegocioException('estructura_ya_no_esta', "{$estructura->tipo->nombre()}: ya no está guardada (se compactó o se vendió), no se ubica.");
        }

        return $estructura;
    }
}
