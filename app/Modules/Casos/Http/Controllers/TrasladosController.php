<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Controllers;

use App\Modules\Casos\Application\Actions\GestionarTrasladoAction;
use App\Modules\Casos\Application\Queries\LogisticaQuery;
use App\Modules\Casos\Application\Services\PosicionDelCaso;
use App\Modules\Casos\Contracts\PredioParaLaLogistica;
use App\Modules\Casos\Domain\Enums\EstadoTraslado;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\Traslado;
use App\Modules\Casos\Http\Requests\CuandoRequest;
use App\Modules\Casos\Http\Requests\TramoRequest;
use App\Modules\Casos\Http\Resources\TrasladoResource;
use App\Modules\Casos\Http\Resources\VehiculoEnLogistica;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Los traslados por tramo y dónde está cada vehículo (§6.1). La pantalla de logística suma lo de Predio. */
final readonly class TrasladosController
{
    public function __construct(
        private GestionarTrasladoAction $traslados,
        private LogisticaQuery $logistica,
        private PredioParaLaLogistica $predio,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate(['estado' => ['sometimes', 'array'], 'estado.*' => [Rule::enum(EstadoTraslado::class)]]);

        return ApiResponse::paginated(
            $this->logistica->traslados(array_values($filtros['estado'] ?? []))->paginate(ApiResponse::perPage($request)),
            TrasladoResource::class,
        );
    }

    public function vehiculos(Request $request): JsonResponse
    {
        $filtros = $request->validate(['buscar' => ['nullable', 'string', 'max:60'], 'ubicacion' => ['nullable', 'uuid']]);
        $pagina = $this->logistica->vehiculos($filtros['buscar'] ?? null, $filtros['ubicacion'] ?? null)->paginate(ApiResponse::perPage($request));
        $aptitudes = $this->predio->aptitudes(array_values(array_map(static fn (Caso $caso): int => $caso->id, $pagina->items())));

        return ApiResponse::paginated($pagina->through(static fn (Caso $caso): array => [
            ...VehiculoEnLogistica::de($caso),
            'posicion' => PosicionDelCaso::de($caso),
            'apto' => $aptitudes[$caso->id]['apto'],
            'motivo_no_apto' => $aptitudes[$caso->id]['motivo'],
        ]));
    }

    /** Lo que queda libre en cada predio, para decidir adónde va un vehículo (E1-CAS-16 (1)). */
    public function lugaresLibres(): JsonResponse
    {
        return ApiResponse::success($this->predio->lugaresLibres());
    }

    public function show(string $traslado): JsonResponse
    {
        return ApiResponse::success(new TrasladoResource($this->logistica->traslado($traslado)));
    }

    public function store(TramoRequest $request, string $caso): JsonResponse
    {
        $traslado = $this->traslados->emitir(
            $caso,
            $request->string('origen')->toString(),
            $request->string('destino')->toString(),
            $request->validated('primera_parada'),
            $request->viaje(),
            Actor::desde($request)->userId(),
        );

        return ApiResponse::created(new TrasladoResource($this->logistica->traslado($traslado->uuid)), "Orden de traslado {$traslado->numero_orden} emitida.");
    }

    public function agregarTramo(TramoRequest $request, string $traslado): JsonResponse
    {
        return $this->respuesta(
            $this->traslados->agregarTramo($traslado, $request->string('destino')->toString(), $request->viaje(), Actor::desde($request)->userId()),
            'El tramo quedó agregado.',
        );
    }

    public function corregirTramo(TramoRequest $request, string $tramo): JsonResponse
    {
        return $this->respuesta($this->traslados->corregirTramo($tramo, $request->viaje(), Actor::desde($request)->userId()), 'El tramo quedó corregido.');
    }

    public function salida(CuandoRequest $request, string $tramo): JsonResponse
    {
        return $this->respuesta($this->traslados->salida($tramo, $request->cuando(), Actor::desde($request)->userId()), 'Salida registrada.');
    }

    public function llegada(CuandoRequest $request, string $tramo): JsonResponse
    {
        return $this->respuesta($this->traslados->llegada($tramo, $request->cuando(), Actor::desde($request)->userId()), 'Llegada registrada.');
    }

    public function cancelar(Request $request, string $tramo): JsonResponse
    {
        return $this->respuesta($this->traslados->cancelar($tramo, Actor::desde($request)->userId()), 'Cancelado.');
    }

    private function respuesta(Traslado $traslado, string $mensaje): JsonResponse
    {
        return ApiResponse::success(new TrasladoResource($this->logistica->traslado($traslado->uuid)), $mensaje);
    }
}
