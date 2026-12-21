<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Controllers;

use App\Modules\Casos\Application\Actions\SaveTransporteAction;
use App\Modules\Casos\Application\Queries\MaestrosQuery;
use App\Modules\Casos\Http\Requests\TransporteRequest;
use App\Modules\Casos\Http\Resources\TransporteResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Los transportes y las grúas, propios y de terceros (§6.1). */
final readonly class TransportesController
{
    public function index(Request $request, MaestrosQuery $maestros): JsonResponse
    {
        return ApiResponse::paginated(
            $maestros->transportes($request->string('buscar')->toString(), $request->boolean('solo_activos'))->paginate(ApiResponse::perPage($request)),
            TransporteResource::class,
        );
    }

    public function store(TransporteRequest $request, SaveTransporteAction $guardar): JsonResponse
    {
        return ApiResponse::created(
            new TransporteResource($guardar->execute(null, $request->datos(), Actor::desde($request))),
            'El transporte quedó en la lista.',
        );
    }

    public function update(TransporteRequest $request, string $transporte, SaveTransporteAction $guardar): JsonResponse
    {
        return ApiResponse::success(
            new TransporteResource($guardar->execute($transporte, $request->datos(), Actor::desde($request))),
            'Se guardaron los datos del transporte.',
        );
    }
}
