<?php

declare(strict_types=1);

namespace App\Shared\Http\Controllers;

use App\Shared\Auth\Actor;
use App\Shared\Etiquetas\EtiquetaEstado;
use App\Shared\Etiquetas\EtiquetasEstado;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Las palabras que ve el cliente en cada estado (§6.3, §8): el estado interno no cambia. */
final readonly class EtiquetasEstadoController
{
    public function index(): JsonResponse
    {
        return ApiResponse::success(EtiquetaEstado::query()->orderBy('maquina')->orderBy('orden')->get(['id', 'maquina', 'valor', 'etiqueta', 'color', 'orden']));
    }

    public function update(Request $request, EtiquetaEstado $etiqueta, EtiquetasEstado $etiquetas): JsonResponse
    {
        $validado = $request->validate([
            'etiqueta' => ['required', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'max:16'],
        ], ['etiqueta.required' => 'Escribí la palabra que se va a ver.']);

        $etiqueta->forceFill([
            'etiqueta' => trim($validado['etiqueta']),
            'color' => $validado['color'] ?? null,
            'updated_by' => Actor::desde($request)->userId(),
        ])->save();
        $etiquetas->olvidar();

        return ApiResponse::success($etiqueta->only(['id', 'maquina', 'valor', 'etiqueta', 'color', 'orden']), 'Se guardó la palabra.');
    }
}
