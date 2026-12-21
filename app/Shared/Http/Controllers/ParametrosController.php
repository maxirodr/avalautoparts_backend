<?php

declare(strict_types=1);

namespace App\Shared\Http\Controllers;

use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Parametros\ActualizarParametro;
use App\Shared\Parametros\CatalogoParametros;
use App\Shared\Parametros\Parametro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Los valores configurables (§8, arquitectura §7): se ven y se cambian con `parametros.editar`. */
final readonly class ParametrosController
{
    public function __construct(private CatalogoParametros $catalogo) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(Parametro::query()->orderBy('clave')->get()->map(fn (Parametro $p): array => $this->fila($p))->all());
    }

    public function update(Request $request, string $clave, ActualizarParametro $actualizar): JsonResponse
    {
        $validado = $request->validate([
            'valor' => ['present'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        $parametro = $actualizar->execute($clave, $validado['valor'], $validado['motivo'] ?? null, Actor::desde($request));

        return ApiResponse::success($this->fila($parametro), 'Se guardó el valor. Rige desde ahora.');
    }

    /** @return array<string, mixed> */
    private function fila(Parametro $parametro): array
    {
        return [
            'clave' => $parametro->clave,
            'modulo' => $parametro->modulo,
            'tipo' => $parametro->tipo->value,
            'valor' => $parametro->valor,
            'descripcion' => $parametro->descripcion,
            'sin_definir' => $parametro->valor === null,
            'mientras_sin_definir' => $parametro->valor === null ? $this->catalogo->get($parametro->clave)?->mientrasSinDefinir : null,
            'vigente_desde' => $parametro->vigente_desde->toIso8601String(),
        ];
    }
}
