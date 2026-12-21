<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Controllers;

use App\Modules\Identidad\Application\Actions\SetFranjaDeRolAction;
use App\Modules\Identidad\Application\Queries\FranjasQuery;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Http\Requests\FranjaDeRolRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** El horario de acceso de cada perfil (§5.2, C.11). A quién se avisa: `avisos/suscripciones/fuera_de_horario`. */
final readonly class FranjasController
{
    public function __construct(private FranjasQuery $franjas) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success($this->franjas->todas());
    }

    public function update(FranjaDeRolRequest $request, Rol $rol, SetFranjaDeRolAction $guardar): JsonResponse
    {
        $guardar->execute($rol->uuid, $request->franjas(), $request->boolean('confirmado'), Actor::desde($request));

        return ApiResponse::success($this->franjas->todas(), 'Se guardó el horario. Rige desde ahora.');
    }
}
