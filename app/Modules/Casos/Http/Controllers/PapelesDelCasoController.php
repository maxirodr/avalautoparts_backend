<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Controllers;

use App\Modules\Casos\Application\Actions\AddFotoCasoAction;
use App\Modules\Casos\Application\Actions\ReencuadrarFotoAction;
use App\Modules\Casos\Application\Actions\UploadDocumentoCasoAction;
use App\Modules\Casos\Domain\Enums\OrigenFoto;
use App\Modules\Casos\Http\Requests\DocumentoRequest;
use App\Modules\Casos\Http\Requests\EncuadreRequest;
use App\Modules\Casos\Http\Requests\FotoRequest;
use App\Modules\Casos\Http\Resources\DocumentoResource;
use App\Modules\Casos\Http\Resources\FotoResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** Documentos digitalizados y fotos del vehículo (§6.1). Se descargan por `archivos/{uuid}`, nunca públicos. */
final readonly class PapelesDelCasoController
{
    public function subirDocumento(DocumentoRequest $request, string $caso, UploadDocumentoCasoAction $subir): JsonResponse
    {
        $documento = $subir->execute(
            $caso,
            $request->string('tipo')->toString(),
            $request->archivo(),
            $request->validated('observacion'),
            Actor::desde($request),
        );

        return ApiResponse::created(new DocumentoResource($documento->load(['tipoDocumento', 'archivo', 'subidoPor'])), 'El documento quedó guardado.');
    }

    public function subirFoto(FotoRequest $request, string $caso, AddFotoCasoAction $agregar): JsonResponse
    {
        $foto = $agregar->execute($caso, $request->foto(), OrigenFoto::Posterior, Actor::desde($request)->userId(), $request->recorte());

        return ApiResponse::created(new FotoResource($foto->load(['archivo', 'archivoOriginal'])), 'La foto quedó guardada.');
    }

    public function encuadrar(EncuadreRequest $request, string $caso, string $foto, ReencuadrarFotoAction $encuadrar): JsonResponse
    {
        $encuadrada = $encuadrar->execute($caso, $foto, $request->recorte(), Actor::desde($request));

        return ApiResponse::success(new FotoResource($encuadrada->load(['archivo', 'archivoOriginal'])), 'La foto quedó con el encuadre nuevo.');
    }
}
