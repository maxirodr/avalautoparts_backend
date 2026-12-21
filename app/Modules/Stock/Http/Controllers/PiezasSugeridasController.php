<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Stock\Application\Actions\ConfirmarPiezasAction;
use App\Modules\Stock\Application\Queries\PiezasSugeridasQuery;
use App\Modules\Stock\Http\Requests\ConfirmarPiezasRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Las tandas de confirmación (§10): una mañana recorriendo vehículo por vehículo. */
final readonly class PiezasSugeridasController
{
    public function __construct(
        private CasoLookup $casos,
        private PiezasSugeridasQuery $sugeridas,
    ) {}

    public function vehiculos(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->sugeridas->vehiculos(ApiResponse::perPage($request)));
    }

    public function delVehiculo(string $caso): JsonResponse
    {
        return ApiResponse::success($this->sugeridas->delVehiculo($this->casoId($caso)));
    }

    public function confirmar(ConfirmarPiezasRequest $request, string $caso, ConfirmarPiezasAction $confirmar): JsonResponse
    {
        $cambios = $confirmar->execute($this->casoId($caso), $request->revisiones(), Actor::desde($request)->userId());

        return ApiResponse::success(['revisadas' => $cambios], 'Piezas revisadas.');
    }

    private function casoId(string $uuid): int
    {
        return $this->casos->porUuid($uuid)->id ?? throw new NotFoundHttpException;
    }
}
