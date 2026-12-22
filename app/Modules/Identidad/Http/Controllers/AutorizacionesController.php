<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Controllers;

use App\Modules\Identidad\Application\Actions\ConfigurarAutorizacionAction;
use App\Modules\Identidad\Application\Actions\ResolverAutorizacionAction;
use App\Modules\Identidad\Application\Queries\AutorizacionesQuery;
use App\Modules\Identidad\Domain\Models\Autorizacion;
use App\Modules\Identidad\Http\Requests\ConfigurarAutorizacionRequest;
use App\Modules\Identidad\Http\Requests\ResolverAutorizacionRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Autorización de un superior (§6.5): lo que espera mi respuesta, lo que pedí, aprobar o rechazar, y qué la pide. */
final readonly class AutorizacionesController
{
    public function __construct(private AutorizacionesQuery $autorizaciones) {}

    public function pendientes(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->autorizaciones->pendientes(Actor::desde($request)->userId(), ApiResponse::perPage($request)));
    }

    public function mias(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->autorizaciones->mias(Actor::desde($request)->userId(), ApiResponse::perPage($request)));
    }

    public function show(Request $request, Autorizacion $autorizacion): JsonResponse
    {
        $userId = Actor::desde($request)->userId();

        // Un pedido ajeno responde igual que uno que no existe (seguridad.md §3).
        if (! $this->autorizaciones->puedeVer($autorizacion, $userId)) {
            throw (new ModelNotFoundException)->setModel(Autorizacion::class);
        }

        return ApiResponse::success($this->autorizaciones->renglon($autorizacion, $userId));
    }

    public function aprobar(ResolverAutorizacionRequest $request, Autorizacion $autorizacion, ResolverAutorizacionAction $resolver): JsonResponse
    {
        $actor = Actor::desde($request);
        $resuelta = $resolver->execute($autorizacion->uuid, true, $request->motivo(), $actor);

        return ApiResponse::success($this->autorizaciones->renglon($resuelta, $actor->userId()), 'Lo autorizaste: ya se aplicó.');
    }

    public function rechazar(ResolverAutorizacionRequest $request, Autorizacion $autorizacion, ResolverAutorizacionAction $resolver): JsonResponse
    {
        $actor = Actor::desde($request);
        $resuelta = $resolver->execute($autorizacion->uuid, false, $request->motivo(), $actor);

        return ApiResponse::success($this->autorizaciones->renglon($resuelta, $actor->userId()), 'Rechazaste el pedido.');
    }

    public function tipos(): JsonResponse
    {
        return ApiResponse::success($this->autorizaciones->configuracion());
    }

    public function configurar(ConfigurarAutorizacionRequest $request, string $tipo, ConfigurarAutorizacionAction $configurar): JsonResponse
    {
        $configurar->execute($tipo, $request->boolean('requiere'), Actor::desde($request));

        return ApiResponse::success($this->autorizaciones->configuracion(), 'Se guardaron los cambios.');
    }
}
