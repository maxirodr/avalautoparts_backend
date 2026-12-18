<?php

declare(strict_types=1);

namespace App\Modules\Predio\Infrastructure;

use App\Modules\Predio\Application\Actions\UbicarVehiculoAction;
use App\Modules\Predio\Contracts\CargaDeUbicaciones;
use App\Modules\Predio\Contracts\ResultadoUbicacionImportada;
use App\Modules\Predio\Contracts\VehiculoImportado;
use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Modules\Predio\Domain\Models\Zona;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;

final readonly class CargaDeUbicacionesEloquent implements CargaDeUbicaciones
{
    public function __construct(private UbicarVehiculoAction $ubicar) {}

    public function ubicar(VehiculoImportado $vehiculo, int $actorId): ResultadoUbicacionImportada
    {
        $ubicacion = Ubicacion::query()->where('nombre', trim($vehiculo->ubicacionNombre))->first()
            ?? throw new ReglaDeNegocioException('ubicacion_inexistente', "No existe la ubicación «{$vehiculo->ubicacionNombre}».");
        $zona = Zona::query()->where('ubicacion_id', $ubicacion->id)->where('letra', mb_strtoupper(trim($vehiculo->zonaLetra)))->first()
            ?? throw new ReglaDeNegocioException('zona_inexistente', "No existe la zona {$vehiculo->zonaLetra} en {$ubicacion->nombre}.");
        $sector = Sector::query()->where('zona_id', $zona->id)->where('numero', $vehiculo->sectorNumero)->first()
            ?? throw new ReglaDeNegocioException('sector_inexistente', "No existe el sector {$zona->letra}-{$vehiculo->sectorNumero} en {$ubicacion->nombre}.");

        $lugar = $this->ubicar->execute(
            $vehiculo->casoId,
            $sector->id,
            MotivoUbicacion::Importacion,
            $actorId,
            respetarTope: false,
            desde: $vehiculo->desde === null ? null : CarbonImmutable::instance($vehiculo->desde),
        );

        return new ResultadoUbicacionImportada($lugar->ubicacion->uuid, $lugar->avisoTope);
    }
}
