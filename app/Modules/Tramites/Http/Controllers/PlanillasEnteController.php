<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Controllers;

use App\Modules\Tramites\Application\Actions\ApplyPlanillaEnteAction;
use App\Modules\Tramites\Application\Actions\ResolveFilasPlanillaAction;
use App\Modules\Tramites\Application\Actions\UploadPlanillaEnteAction;
use App\Modules\Tramites\Application\Queries\PlanillasDelTramiteQuery;
use App\Modules\Tramites\Domain\Models\PlanillaEnte;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Http\Requests\PlanillaEnteRequest;
use App\Modules\Tramites\Http\Requests\ResolverFilasRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** La planilla que entrega el ente (§6.3, C.2): subirla, revisarla, cargarla y volver a imprimirla. */
final readonly class PlanillasEnteController
{
    public function __construct(private PlanillasDelTramiteQuery $planillas) {}

    public function index(Tramite $tramite): JsonResponse
    {
        return ApiResponse::success($this->planillas->lista($tramite));
    }

    public function store(PlanillaEnteRequest $request, string $tramite, UploadPlanillaEnteAction $subir): JsonResponse
    {
        return ApiResponse::created(
            $this->planillas->detalle($subir->execute($tramite, $request->planilla(), Actor::desde($request))),
            'Planilla leída. Revisala antes de cargarla.',
        );
    }

    public function show(PlanillaEnte $planilla): JsonResponse
    {
        return ApiResponse::success($this->planillas->detalle($planilla));
    }

    public function resolver(ResolverFilasRequest $request, string $planilla, ResolveFilasPlanillaAction $resolver): JsonResponse
    {
        return ApiResponse::success(
            $this->planillas->detalle($resolver->execute($planilla, $request->filas(), Actor::desde($request))),
            'Renglones actualizados.',
        );
    }

    public function cargar(Request $request, string $planilla, ApplyPlanillaEnteAction $aplicar): JsonResponse
    {
        return ApiResponse::success(
            $this->planillas->detalle($aplicar->execute($planilla, $request->boolean('confirmar'), Actor::desde($request))),
            'Las piezas quedaron cargadas con sus obleas.',
        );
    }
}
