<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Stock\Application\Queries\ConsultaMostradorQuery;
use App\Modules\Stock\Application\Queries\OpcionesDelMostradorQuery;
use App\Modules\Stock\Http\Requests\ConsultaMostradorRequest;
use App\Modules\Stock\Http\Resources\PiezaEnMostradorResource;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** La consulta del mostrador (§6.4, C.4): el "¿lo tenés?" en segundos. */
final readonly class MostradorController
{
    public function buscar(ConsultaMostradorRequest $request, ConsultaMostradorQuery $consulta): JsonResponse
    {
        return ApiResponse::paginated($consulta->buscar($request->toData(), ApiResponse::perPage($request)), PiezaEnMostradorResource::class);
    }

    public function opciones(OpcionesDelMostradorQuery $opciones): JsonResponse
    {
        return ApiResponse::success($opciones->todas());
    }
}
