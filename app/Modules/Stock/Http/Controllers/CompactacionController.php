<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Stock\Application\Actions\MarcarParaCompactarAction;
use App\Modules\Stock\Application\Actions\RegistrarRetiroParaCompactarAction;
use App\Modules\Stock\Application\Queries\CompactacionQuery;
use App\Modules\Stock\Application\Services\FilasDeCompactacion;
use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Models\Compactacion;
use App\Modules\Stock\Http\Requests\MarcarParaCompactarRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * La compactación (§6.4, C.4, E2-STK-05): los candidatos con su detalle, marcar «listo para compactar» —que no libera
 * el lugar— y registrar que se lo llevaron, que es lo que lo libera.
 */
final readonly class CompactacionController
{
    public function __construct(
        private CasoLookup $casos,
        private CompactacionQuery $compactacion,
    ) {}

    public function candidatos(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->compactacion->candidatos(max(1, $request->integer('page', 1)), ApiResponse::perPage($request)));
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['estado' => ['nullable', Rule::enum(EstadoCompactacion::class)]], ['estado.enum' => 'Ese estado no existe.']);

        return ApiResponse::paginated($this->compactacion->listado(
            $request->enum('estado', EstadoCompactacion::class) ?? EstadoCompactacion::Marcada,
            ApiResponse::perPage($request),
        ));
    }

    public function show(string $caso): JsonResponse
    {
        return ApiResponse::success($this->compactacion->delVehiculo($this->casoId($caso)));
    }

    public function marcar(MarcarParaCompactarRequest $request, string $caso, MarcarParaCompactarAction $marcar): JsonResponse
    {
        $compactacion = $marcar->execute(
            $this->casoId($caso),
            $request->estructura(),
            $request->via(),
            $request->filled('motivo') ? $request->string('motivo')->toString() : null,
            $request->boolean('confirmada'),
            Actor::desde($request),
        );

        return ApiResponse::success(FilasDeCompactacion::compactacion($compactacion), match ($compactacion->estado) {
            EstadoCompactacion::EsperandoAutorizacion => 'Tiene algo pendiente: quedó esperando la autorización de un superior.',
            EstadoCompactacion::Retirada => 'Ese vehículo ya se compactó.',
            default => 'Quedó listo para compactar. Sigue ocupando su lugar hasta que se lo lleven.',
        });
    }

    public function retirar(Request $request, Compactacion $compactacion, RegistrarRetiroParaCompactarAction $retirar): JsonResponse
    {
        [$compactacion, $lugar] = $retirar->execute($compactacion, Actor::desde($request)->userId());

        return ApiResponse::success(
            [...FilasDeCompactacion::compactacion($compactacion), 'lugar_liberado' => $lugar],
            $lugar === null ? 'Quedó registrado que se lo llevaron a compactar.' : "Quedó registrado que se lo llevaron a compactar: {$lugar} quedó libre.",
        );
    }

    private function casoId(string $uuid): int
    {
        return $this->casos->porUuid(mb_strtolower($uuid))->id ?? throw new NotFoundHttpException;
    }
}
