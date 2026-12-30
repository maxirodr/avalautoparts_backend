<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Http\Controllers;

use App\Modules\Importacion\Application\Services\CatalogoImportadores;
use App\Modules\Importacion\Application\Services\LugaresDeLaCorrida;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Esquemas\Columna;
use App\Modules\Importacion\Domain\Esquemas\EsquemaConFecha;
use App\Modules\Importacion\Domain\Esquemas\EsquemaConUbicacion;
use App\Modules\Predio\Contracts\UbicacionResumen;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** Qué planillas se pueden subir, con sus columnas, y los lugares para elegir (predio por predio, §10). */
final readonly class TiposController
{
    public function index(CatalogoImportadores $catalogo, LugaresDeLaCorrida $lugares): JsonResponse
    {
        return ApiResponse::success(array_map(static function (TipoImportacion $tipo) use ($catalogo, $lugares): array {
            $esquema = $catalogo->esquema($tipo);
            $ubicacion = $esquema instanceof EsquemaConUbicacion ? $esquema->ubicacion() : null;

            return [
                'tipo' => $tipo->value,
                'nombre' => $tipo->nombre(),
                'columnas' => array_map(static fn (Columna $c): array => [
                    'nombre' => $c->encabezados[0] ?? $c->clave, 'obligatoria' => $c->requerida,
                ], $esquema->columnas()),
                'lugar' => $ubicacion?->value,
                'lugares' => $ubicacion === null ? [] : array_map(
                    static fn (UbicacionResumen $u): array => ['uuid' => $u->uuid, 'nombre' => $u->nombre],
                    $lugares->para($ubicacion),
                ),
                'admite_desde' => $esquema instanceof EsquemaConFecha,
            ];
        }, $catalogo->disponibles()));
    }
}
