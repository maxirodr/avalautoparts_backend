<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Stock\Application\Actions\AgregarFotoDePiezaAction;
use App\Modules\Stock\Application\Queries\FichaDePiezaQuery;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Shared\Auth\Actor;
use App\Shared\Http\Requests\FotoSubidaRequest;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

final readonly class PiezasController
{
    public function mostrar(Pieza $pieza, FichaDePiezaQuery $ficha): JsonResponse
    {
        return ApiResponse::success($ficha->de($pieza));
    }

    public function sumarFoto(FotoSubidaRequest $request, Pieza $pieza, AgregarFotoDePiezaAction $agregar): JsonResponse
    {
        $subida = $request->foto();
        $foto = $agregar->execute($pieza, (string) $subida->get(), (string) $subida->getMimeType(), Actor::desde($request)->userId());

        return ApiResponse::created(['uuid' => $foto->uuid], 'Foto guardada.');
    }
}
