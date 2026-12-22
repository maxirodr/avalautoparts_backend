<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Controllers;

use App\Modules\Identidad\Application\Actions\CreateRolAction;
use App\Modules\Identidad\Application\Actions\DeleteRolAction;
use App\Modules\Identidad\Application\Actions\SaveMatrizAction;
use App\Modules\Identidad\Application\Actions\UpdateRolAction;
use App\Modules\Identidad\Application\Queries\MatrizQuery;
use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Application\Services\PermisosDelActor;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Http\Requests\CrearRolRequest;
use App\Modules\Identidad\Http\Requests\EditarRolRequest;
use App\Modules\Identidad\Http\Requests\GuardarMatrizRequest;
use App\Modules\Identidad\Http\Resources\MatrizResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** El panel de permisos (C.11): la grilla, guardar los cambios, y crear, dividir, combinar o borrar roles. */
final readonly class MatrizController
{
    public function __construct(
        private MatrizQuery $matriz,
        private PermisosDelActor $actorPuede,
        private AdministracionDePersonas $administracion,
    ) {}

    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success($this->grilla(Actor::desde($request)));
    }

    public function update(GuardarMatrizRequest $request, SaveMatrizAction $save): JsonResponse
    {
        $actor = Actor::desde($request);
        $save->execute($request->toData(), $actor);

        return ApiResponse::success($this->grilla($actor), 'Se guardaron los cambios. Rigen desde ahora.');
    }

    public function crearRol(CrearRolRequest $request, CreateRolAction $create): JsonResponse
    {
        $actor = Actor::desde($request);
        $rol = $create->execute($request->toData(), $actor);

        return ApiResponse::created($this->grilla($actor), "Se creó el rol «{$rol->nombre}».");
    }

    public function editarRol(EditarRolRequest $request, Rol $rol, UpdateRolAction $update): JsonResponse
    {
        $actor = Actor::desde($request);
        $update->execute(
            $rol->uuid,
            $request->has('nombre') ? trim($request->string('nombre')->toString()) : null,
            $request->has('fijo') ? $request->boolean('fijo') : null,
            $request->has('activo') ? $request->boolean('activo') : null,
            $actor,
        );

        return ApiResponse::success($this->grilla($actor), 'Se guardó el rol.');
    }

    public function borrarRol(Request $request, Rol $rol, DeleteRolAction $delete): JsonResponse
    {
        $actor = Actor::desde($request);
        $delete->execute($rol->uuid, $actor);

        return ApiResponse::success($this->grilla($actor), "Se borró el rol «{$rol->nombre}».");
    }

    /** @return array<string, mixed> */
    private function grilla(Actor $actor): array
    {
        $alcance = $this->administracion->alcance($actor);

        return (new MatrizResource(
            $this->matriz->roles()->filter(fn (Rol $rol): bool => $alcance->veRol($rol->area_id))->values(),
            $this->matriz->permisos()->filter(fn (Permiso $p): bool => $alcance->vePermisoEnLaMatriz($p->clave, $p->area_id, $p->protegido))->values(),
            $this->actorPuede->puedeTocarProtegidos($actor),
            $this->actorPuede->esAdministradorGeneral($actor),
            $alcance,
        ))->toArray();
    }
}
