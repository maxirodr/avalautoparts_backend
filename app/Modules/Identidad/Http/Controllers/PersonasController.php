<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Controllers;

use App\Models\User;
use App\Modules\Identidad\Application\Actions\ChangeRolesDePersonaAction;
use App\Modules\Identidad\Application\Actions\CreatePersonaAction;
use App\Modules\Identidad\Application\Actions\SetAjusteDePersonaAction;
use App\Modules\Identidad\Application\Actions\UpdatePersonaAction;
use App\Modules\Identidad\Application\Queries\FichaDePersonaQuery;
use App\Modules\Identidad\Application\Queries\OpcionesDeAdministracionQuery;
use App\Modules\Identidad\Application\Queries\PersonasQuery;
use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Http\Requests\AjusteDePersonaRequest;
use App\Modules\Identidad\Http\Requests\CambiarRolesDePersonaRequest;
use App\Modules\Identidad\Http\Requests\CrearPersonaRequest;
use App\Modules\Identidad\Http\Requests\EditarPersonaRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Usuarios (C.11): alta, edición, acceso sí / no, roles con un clic y ajustes puntuales (§5.2). */
final readonly class PersonasController
{
    public function __construct(
        private AdministracionDePersonas $administracion,
        private PersonasQuery $personas,
        private FichaDePersonaQuery $ficha,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $alcance = $this->administracion->alcance(Actor::desde($request));
        $pagina = $this->personas->listar($alcance, [
            'estado' => $request->query('estado') === null ? null : $request->string('estado')->toString(),
            'sucursal' => $request->query('sucursal') === null ? null : $request->string('sucursal')->toString(),
            'area' => $request->query('area') === null ? null : $request->string('area')->toString(),
            'rol' => $request->query('rol') === null ? null : $request->string('rol')->toString(),
            'buscar' => $request->string('buscar')->toString(),
        ], ApiResponse::perPage($request));

        return ApiResponse::paginated($pagina->through(fn (User $u): array => $this->ficha->renglon($u, $alcance)));
    }

    public function resumen(Request $request): JsonResponse
    {
        return ApiResponse::success($this->personas->resumen($this->administracion->alcance(Actor::desde($request))));
    }

    public function opciones(Request $request, OpcionesDeAdministracionQuery $opciones): JsonResponse
    {
        return ApiResponse::success($opciones->para($this->administracion->alcance(Actor::desde($request))));
    }

    public function show(Request $request, User $persona): JsonResponse
    {
        $alcance = $this->administracion->alcance(Actor::desde($request));
        $this->administracion->exigirVer($alcance, $persona);

        return ApiResponse::success($this->ficha->ficha($persona, $alcance));
    }

    public function store(CrearPersonaRequest $request, CreatePersonaAction $create): JsonResponse
    {
        $actor = Actor::desde($request);
        $persona = $create->execute($request->toData(), $actor);

        return ApiResponse::created(
            $this->ficha->ficha($persona, $this->administracion->alcance($actor)),
            "Se dio de alta a {$persona->name}. Le llegó un correo para elegir su contraseña.",
        );
    }

    public function update(EditarPersonaRequest $request, User $persona, UpdatePersonaAction $update): JsonResponse
    {
        $actor = Actor::desde($request);
        $persona = $update->execute($persona->uuid, $request->toData(), $actor);

        return ApiResponse::success($this->ficha->ficha($persona, $this->administracion->alcance($actor)), 'Se guardaron los cambios.');
    }

    public function roles(CambiarRolesDePersonaRequest $request, User $persona, ChangeRolesDePersonaAction $change): JsonResponse
    {
        $actor = Actor::desde($request);
        $persona = $change->execute($persona->uuid, $request->roles(), $actor);

        return ApiResponse::success($this->ficha->ficha($persona->refresh(), $this->administracion->alcance($actor)), 'Se cambiaron los roles. Rigen desde ahora.');
    }

    public function ajustar(AjusteDePersonaRequest $request, User $persona, string $clave, SetAjusteDePersonaAction $ajustar): JsonResponse
    {
        $actor = Actor::desde($request);
        $ajustar->execute($persona->uuid, $clave, $request->efecto(), $request->motivo(), $actor);

        return ApiResponse::success($this->ficha->ficha($persona->refresh(), $this->administracion->alcance($actor)), 'Se guardó el ajuste. Rige desde ahora.');
    }

    public function quitarAjuste(Request $request, User $persona, string $clave, SetAjusteDePersonaAction $ajustar): JsonResponse
    {
        $actor = Actor::desde($request);
        $ajustar->execute($persona->uuid, $clave, null, null, $actor);

        return ApiResponse::success($this->ficha->ficha($persona->refresh(), $this->administracion->alcance($actor)), 'Se sacó el ajuste: vuelve a regir lo de sus roles.');
    }
}
