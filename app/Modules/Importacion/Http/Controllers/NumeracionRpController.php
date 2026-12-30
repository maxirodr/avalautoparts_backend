<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Http\Controllers;

use App\Modules\Casos\Contracts\NumeracionDelRp;
use App\Modules\Importacion\Application\Actions\ContinuarRpAction;
use App\Modules\Importacion\Http\Requests\ContinuarRpRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** El día del cambio (E1-IMP-08 crit. 1): desde qué número sigue el RP. */
final readonly class NumeracionRpController
{
    public function show(NumeracionDelRp $numeracion): JsonResponse
    {
        return ApiResponse::success($this->estado($numeracion));
    }

    public function update(ContinuarRpRequest $request, ContinuarRpAction $continuar, NumeracionDelRp $numeracion): JsonResponse
    {
        $continuar->execute($request->integer('siguiente'), Actor::desde($request));

        return ApiResponse::success($this->estado($numeracion), 'Listo: el próximo caso nuevo recibe ese RP.');
    }

    /** @return array{mayor_cargado: int|null, siguiente: int} */
    private function estado(NumeracionDelRp $numeracion): array
    {
        return ['mayor_cargado' => $numeracion->mayorCargado(), 'siguiente' => $numeracion->siguiente()];
    }
}
