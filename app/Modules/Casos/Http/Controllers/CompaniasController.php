<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Controllers;

use App\Modules\Casos\Application\Actions\SaveCompaniaAction;
use App\Modules\Casos\Application\Actions\SaveTramitadorAction;
use App\Modules\Casos\Application\Queries\MaestrosQuery;
use App\Modules\Casos\Http\Requests\CompaniaRequest;
use App\Modules\Casos\Http\Requests\TramitadorRequest;
use App\Modules\Casos\Http\Resources\CompaniaResource;
use App\Modules\Casos\Http\Resources\TramitadorResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Las compañías con sus tramitadores y sus correos (§6.1). */
final readonly class CompaniasController
{
    public function __construct(private MaestrosQuery $maestros) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::paginated(
            $this->maestros->companias($request->string('buscar')->toString(), $request->boolean('solo_activas'))->paginate(ApiResponse::perPage($request)),
            CompaniaResource::class,
        );
    }

    public function show(string $compania): JsonResponse
    {
        return ApiResponse::success(new CompaniaResource($this->maestros->compania($compania)));
    }

    public function store(CompaniaRequest $request, SaveCompaniaAction $guardar): JsonResponse
    {
        $compania = $guardar->execute(null, $request->datos(), Actor::desde($request));

        return ApiResponse::created(new CompaniaResource($this->maestros->compania($compania->uuid)), 'La compañía quedó en la lista.');
    }

    public function update(CompaniaRequest $request, string $compania, SaveCompaniaAction $guardar): JsonResponse
    {
        $guardar->execute($compania, $request->datos(), Actor::desde($request));

        return ApiResponse::success(new CompaniaResource($this->maestros->compania($compania)), 'Se guardaron los datos de la compañía.');
    }

    public function agregarTramitador(TramitadorRequest $request, string $compania, SaveTramitadorAction $guardar): JsonResponse
    {
        $tramitador = $guardar->execute($compania, null, $request->datos(), Actor::desde($request));

        return ApiResponse::created(new TramitadorResource($tramitador), 'El tramitador quedó en la compañía.');
    }

    public function editarTramitador(TramitadorRequest $request, string $compania, string $tramitador, SaveTramitadorAction $guardar): JsonResponse
    {
        $editado = $guardar->execute($compania, $tramitador, $request->datos(), Actor::desde($request));

        return ApiResponse::success(new TramitadorResource($editado), 'Se guardaron los datos del tramitador.');
    }
}
