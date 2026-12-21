<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Controllers;

use App\Modules\Casos\Application\Actions\CompletePorIdentificarAction;
use App\Modules\Casos\Application\Actions\RecordHitoAction;
use App\Modules\Casos\Application\Actions\RegisterCasoAction;
use App\Modules\Casos\Application\Actions\UpdateCasoAction;
use App\Modules\Casos\Application\Queries\BandejaDeCasosQuery;
use App\Modules\Casos\Application\Queries\FichaDelCasoQuery;
use App\Modules\Casos\Application\Services\ColumnasDeOtrosModulos;
use App\Modules\Casos\Application\Services\RpDelCaso;
use App\Modules\Casos\Http\Requests\FichaCasoRequest;
use App\Modules\Casos\Http\Requests\FiltrosDeBandejaRequest;
use App\Modules\Casos\Http\Requests\HitoRequest;
use App\Modules\Casos\Http\Resources\CasoEnBandejaResource;
use App\Modules\Casos\Http\Resources\CasoResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** El caso del vehículo (§6.1): la bandeja, la ficha, el alta con su RP y los movimientos. */
final readonly class CasosController
{
    public function __construct(private FichaDelCasoQuery $ficha) {}

    public function index(FiltrosDeBandejaRequest $request, BandejaDeCasosQuery $bandeja, ColumnasDeOtrosModulos $columnas): JsonResponse
    {
        $pagina = $bandeja->consulta($request->filtros())->paginate(ApiResponse::perPage($request));
        $columnas->cargar($pagina->items());

        return ApiResponse::paginated($pagina, CasoEnBandejaResource::class);
    }

    public function resumen(BandejaDeCasosQuery $bandeja): JsonResponse
    {
        return ApiResponse::success($bandeja->resumen());
    }

    /** El RP que va a tomar el alta. Se confirma al guardar: si otra persona guarda antes, toma el siguiente. */
    public function rpPropuesto(RpDelCaso $rp): JsonResponse
    {
        return ApiResponse::success(['rp' => $rp->propuesto()]);
    }

    public function show(string $caso): JsonResponse
    {
        return ApiResponse::success(new CasoResource($this->ficha->porUuid($caso)));
    }

    public function store(FichaCasoRequest $request, RegisterCasoAction $registrar): JsonResponse
    {
        $caso = $registrar->execute($request->datos(), Actor::desde($request));

        return ApiResponse::created(new CasoResource($this->ficha->porUuid($caso->uuid)), "El caso quedó con el RP {$caso->rp}.");
    }

    public function completar(FichaCasoRequest $request, string $caso, CompletePorIdentificarAction $completar): JsonResponse
    {
        $completado = $completar->execute($caso, $request->datos(), Actor::desde($request));

        return ApiResponse::success(new CasoResource($this->ficha->porUuid($caso)), "El caso quedó con el RP {$completado->rp}.");
    }

    public function update(FichaCasoRequest $request, string $caso, UpdateCasoAction $editar): JsonResponse
    {
        $editar->execute($caso, $request->datos(), Actor::desde($request));

        return ApiResponse::success(new CasoResource($this->ficha->porUuid($caso)), 'Se guardaron los datos del caso.');
    }

    public function registrarHito(HitoRequest $request, string $caso, RecordHitoAction $registrar): JsonResponse
    {
        $registrar->execute($caso, $request->datos(), Actor::desde($request));

        return ApiResponse::created(new CasoResource($this->ficha->porUuid($caso)), 'El movimiento quedó registrado.');
    }
}
