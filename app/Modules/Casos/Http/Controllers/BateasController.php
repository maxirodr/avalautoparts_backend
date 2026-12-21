<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Controllers;

use App\Modules\Casos\Application\Actions\GestionarBateaAction;
use App\Modules\Casos\Application\Queries\LogisticaQuery;
use App\Modules\Casos\Domain\Models\Batea;
use App\Modules\Casos\Http\Requests\BateaRequest;
use App\Modules\Casos\Http\Requests\CuandoRequest;
use App\Modules\Casos\Http\Resources\BateaResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Las bateas (§6.1): varios vehículos en un viaje, el costo repartido y el contenido del remito. */
final readonly class BateasController
{
    public function __construct(
        private GestionarBateaAction $bateas,
        private LogisticaQuery $logistica,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::paginated(
            $this->logistica->bateas($request->boolean('todas'))->paginate(ApiResponse::perPage($request)),
            BateaResource::class,
        );
    }

    public function show(string $batea): JsonResponse
    {
        return ApiResponse::success(new BateaResource($this->logistica->batea($batea)));
    }

    public function store(BateaRequest $request): JsonResponse
    {
        $batea = $this->bateas->armar(
            $request->casos(),
            $request->string('origen')->toString(),
            $request->string('destino')->toString(),
            $request->viaje(),
            Actor::desde($request)->userId(),
        );

        return ApiResponse::created(new BateaResource($this->logistica->batea($batea->uuid)), "Batea {$batea->numero} armada.");
    }

    public function update(BateaRequest $request, string $batea): JsonResponse
    {
        return $this->respuesta($this->bateas->corregir(
            $batea,
            $request->viaje(),
            $request->validated('remito_talonario'),
            $request->validated('cot'),
            Actor::desde($request)->userId(),
        ), 'La batea quedó corregida.');
    }

    public function salida(CuandoRequest $request, string $batea): JsonResponse
    {
        return $this->respuesta($this->bateas->salida($batea, $request->cuando(), Actor::desde($request)->userId()), 'Salida registrada.');
    }

    public function llegada(CuandoRequest $request, string $batea): JsonResponse
    {
        return $this->respuesta($this->bateas->llegada($batea, $request->cuando(), Actor::desde($request)->userId()), 'Llegada registrada.');
    }

    public function cancelar(Request $request, string $batea): JsonResponse
    {
        return $this->respuesta($this->bateas->cancelar($batea, Actor::desde($request)->userId()), 'La batea quedó cancelada.');
    }

    private function respuesta(Batea $batea, string $mensaje): JsonResponse
    {
        return ApiResponse::success(new BateaResource($this->logistica->batea($batea->uuid)), $mensaje);
    }
}
