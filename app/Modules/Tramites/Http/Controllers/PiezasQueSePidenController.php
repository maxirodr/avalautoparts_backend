<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Controllers;

use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\PiezaCatalogoData;
use App\Modules\Tramites\Contracts\TipoVehiculo;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Las piezas que Aval pide hoy para un auto, una camioneta o un camión (§6.1, §6.3). */
final readonly class PiezasQueSePidenController
{
    public function __invoke(Request $request, CatalogoPiezas $catalogo): JsonResponse
    {
        $datos = $request->validate(['tipo_vehiculo' => ['required', Rule::enum(TipoVehiculo::class)]]);

        return ApiResponse::success(array_map(static fn (PiezaCatalogoData $p): array => [
            'pieza_uuid' => $p->uuid,
            'codigo' => $p->codigoOficial,
            'descripcion' => $p->descripcion,
        ], $catalogo->paraTipoVehiculo(TipoVehiculo::from($datos['tipo_vehiculo']))));
    }
}
