<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Stock\Application\Actions\GuardarEstanteriaAction;
use App\Modules\Stock\Application\Queries\DepositosQuery;
use App\Modules\Stock\Domain\Enums\TipoEstanteria;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Http\Requests\EstanteriaRequest;
use App\Modules\Stock\Http\Resources\EstanteriaResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Depósitos de autopartes con sus estanterías (E1-STK-05, §6.4). */
final readonly class DepositosController
{
    public function index(DepositosQuery $depositos): JsonResponse
    {
        return ApiResponse::success($depositos->todos());
    }

    public function crearEstanteria(EstanteriaRequest $request, string $ubicacion, Ubicaciones $ubicaciones, GuardarEstanteriaAction $guardar): JsonResponse
    {
        $deposito = $ubicaciones->porUuid($ubicacion) ?? throw new NotFoundHttpException;

        $estanteria = $guardar->crear(
            $deposito->id,
            $request->string('nombre')->toString(),
            $request->enum('tipo', TipoEstanteria::class) ?? TipoEstanteria::Estanteria,
            $request->filled('capacidad') ? $request->integer('capacidad') : null,
            Actor::desde($request),
        );

        return ApiResponse::created(new EstanteriaResource($estanteria), 'Se agregó la estantería.');
    }

    public function editarEstanteria(EstanteriaRequest $request, Estanteria $estanteria, GuardarEstanteriaAction $guardar): JsonResponse
    {
        $guardar->editar(
            $estanteria,
            $request->string('nombre')->toString(),
            $request->filled('capacidad') ? $request->integer('capacidad') : null,
            $request->boolean('activo', true),
            Actor::desde($request),
        );

        return ApiResponse::success(new EstanteriaResource($estanteria), 'Se guardó la estantería.');
    }
}
