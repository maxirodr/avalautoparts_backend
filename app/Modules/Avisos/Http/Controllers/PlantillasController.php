<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Controllers;

use App\Modules\Avisos\Application\Actions\EditarPlantillaAction;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use App\Modules\Avisos\Http\Requests\EditarPlantillaRequest;
use App\Modules\Avisos\Http\Resources\PlantillaResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** Los textos ya armados de los avisos (§6.1, DN-05): se editan con el permiso de las palabras de los estados. */
final readonly class PlantillasController
{
    public function index(): JsonResponse
    {
        return ApiResponse::success(PlantillaResource::collection(PlantillaAviso::query()->orderBy('nombre')->get()));
    }

    public function update(EditarPlantillaRequest $request, PlantillaAviso $plantilla, EditarPlantillaAction $editar): JsonResponse
    {
        $editar->execute(
            $plantilla,
            $request->string('asunto')->toString(),
            $request->string('cuerpo')->toString(),
            $request->boolean('activo'),
            Actor::desde($request),
        );

        return ApiResponse::success(new PlantillaResource($plantilla), 'Se guardó el texto del aviso.');
    }
}
