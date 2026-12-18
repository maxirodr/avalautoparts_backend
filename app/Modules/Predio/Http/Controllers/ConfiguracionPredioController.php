<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Controllers;

use App\Modules\Predio\Application\Actions\GuardarSectorAction;
use App\Modules\Predio\Application\Actions\GuardarUbicacionAction;
use App\Modules\Predio\Application\Actions\GuardarZonaAction;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Modules\Predio\Domain\Models\Zona;
use App\Modules\Predio\Http\Requests\SectorRequest;
use App\Modules\Predio\Http\Requests\UbicacionRequest;
use App\Modules\Predio\Http\Requests\ZonaRequest;
use App\Modules\Predio\Http\Resources\SectorResource;
use App\Modules\Predio\Http\Resources\UbicacionResource;
use App\Modules\Predio\Http\Resources\ZonaResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** Ubicaciones, predios, zonas y sectores con su tope (E1-PRE-01, §6.2 y §6.4). */
final readonly class ConfiguracionPredioController
{
    public function ubicaciones(): JsonResponse
    {
        return ApiResponse::success(UbicacionResource::collection(Ubicacion::query()->orderBy('orden')->orderBy('nombre')->get()));
    }

    public function crearUbicacion(UbicacionRequest $request, GuardarUbicacionAction $guardar): JsonResponse
    {
        $ubicacion = $guardar->crear($request->toData(), Actor::desde($request));

        return ApiResponse::created(new UbicacionResource($ubicacion), 'Se agregó la ubicación.');
    }

    public function editarUbicacion(UbicacionRequest $request, Ubicacion $ubicacion, GuardarUbicacionAction $guardar): JsonResponse
    {
        $guardar->editar($ubicacion, $request->toData(), Actor::desde($request));

        return ApiResponse::success(new UbicacionResource($ubicacion), 'Se guardó la ubicación.');
    }

    public function zonas(Ubicacion $ubicacion): JsonResponse
    {
        $zonas = $ubicacion->zonas()->orderBy('orden')->orderBy('letra')
            ->with(['sectores' => fn ($q) => $q->orderByDesc('es_provisorio')->orderBy('numero')])
            ->get();

        return ApiResponse::success(ZonaResource::collection($zonas));
    }

    public function crearZona(ZonaRequest $request, Ubicacion $ubicacion, GuardarZonaAction $guardar): JsonResponse
    {
        $zona = $guardar->crear($ubicacion, $request->toData(), Actor::desde($request));

        return ApiResponse::created(new ZonaResource($zona), 'Se agregó la zona.');
    }

    public function editarZona(ZonaRequest $request, Zona $zona, GuardarZonaAction $guardar): JsonResponse
    {
        $guardar->editar($zona, $request->toData(), Actor::desde($request));

        return ApiResponse::success(new ZonaResource($zona), 'Se guardó la zona.');
    }

    public function crearSector(SectorRequest $request, Zona $zona, GuardarSectorAction $guardar): JsonResponse
    {
        $sector = $guardar->crear($zona, $request->toData(), Actor::desde($request));

        return ApiResponse::created(new SectorResource($sector), 'Se agregó el sector.');
    }

    public function editarSector(SectorRequest $request, Sector $sector, GuardarSectorAction $guardar): JsonResponse
    {
        $guardar->editar($sector, $request->toData(), Actor::desde($request));

        return ApiResponse::success(new SectorResource($sector), 'Se guardó el sector.');
    }
}
