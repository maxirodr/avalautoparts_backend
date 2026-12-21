<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Controllers;

use App\Modules\Tramites\Application\Actions\SetPiezasPedidasAction;
use App\Modules\Tramites\Application\Queries\CatalogoConVigenciasQuery;
use App\Modules\Tramites\Http\Requests\PiezasPedidasRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** Qué piezas del catálogo del ente pide Aval, activadas y desactivadas con fecha (§6.3). */
final readonly class CatalogoController
{
    public function __construct(private CatalogoConVigenciasQuery $catalogo) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success($this->catalogo->listar());
    }

    public function pedidas(PiezasPedidasRequest $request, SetPiezasPedidasAction $cambiar): JsonResponse
    {
        $cuantas = $cambiar->execute($request->piezas(), $request->boolean('pedida'), $request->desde(), Actor::desde($request));

        return ApiResponse::success($this->catalogo->listar(), $cuantas === 1 ? 'Se cambió 1 pieza.' : "Se cambiaron {$cuantas} piezas.");
    }
}
