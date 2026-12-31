<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Stock\Application\Actions\GuardarCodigoEquivalenciaAction;
use App\Modules\Stock\Application\Queries\EquivalenciasQuery;
use App\Modules\Stock\Domain\Models\CodigoEquivalencia;
use App\Modules\Stock\Http\Requests\CodigoEquivalenciaRequest;
use App\Modules\Stock\Http\Resources\PiezaEnMostradorResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** La tabla de códigos de equivalencia entre modelos (§6.5, E2-ORD-06): la arma el cliente y la ven los vendedores. */
final readonly class EquivalenciasController
{
    public function __construct(private EquivalenciasQuery $equivalencias) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'pieza_catalogo_id' => ['nullable', 'integer', 'min:1'],
            'modelo_id' => ['nullable', 'integer', 'min:1'],
            'buscar' => ['nullable', 'string', 'max:20'],
        ]);

        return ApiResponse::paginated($this->equivalencias->listado(
            $request->filled('pieza_catalogo_id') ? $request->integer('pieza_catalogo_id') : null,
            $request->filled('modelo_id') ? $request->integer('modelo_id') : null,
            $request->filled('buscar') ? $request->string('buscar')->trim()->toString() : null,
            ApiResponse::perPage($request),
        ));
    }

    public function opciones(): JsonResponse
    {
        return ApiResponse::success($this->equivalencias->opciones());
    }

    public function store(CodigoEquivalenciaRequest $request, GuardarCodigoEquivalenciaAction $guardar): JsonResponse
    {
        return ApiResponse::created($this->equivalencias->uno($guardar->crear($request->datos(), Actor::desde($request))), 'Se agregó el código de equivalencia.');
    }

    public function update(CodigoEquivalenciaRequest $request, CodigoEquivalencia $equivalencia, GuardarCodigoEquivalenciaAction $guardar): JsonResponse
    {
        return ApiResponse::success($this->equivalencias->uno($guardar->editar($equivalencia, $request->datos(), Actor::desde($request))), 'Se guardó el código de equivalencia.');
    }

    public function destroy(CodigoEquivalencia $equivalencia, GuardarCodigoEquivalenciaAction $guardar): JsonResponse
    {
        $uuid = $equivalencia->uuid;
        $guardar->eliminar($equivalencia);

        return ApiResponse::success(['uuid' => $uuid], 'Se eliminó el código de equivalencia.');
    }

    /** H-VEN-05: en el mostrador, las piezas de otros modelos que le sirven igual a ese vehículo. */
    public function delMostrador(Request $request): JsonResponse
    {
        $request->validate([
            'pieza_catalogo_id' => ['required', 'integer', 'min:1'],
            'modelo_id' => ['required', 'integer', 'min:1'],
            'anio' => ['required', 'integer', 'min:1900', 'max:2100'],
        ], [
            'pieza_catalogo_id.required' => 'Elegí la pieza.',
            'modelo_id.required' => 'Elegí el modelo del vehículo.',
            'anio.*' => 'Poné el año con cuatro números.',
        ]);

        return ApiResponse::paginated(
            $this->equivalencias->delMostrador($request->integer('pieza_catalogo_id'), $request->integer('modelo_id'), $request->integer('anio'), ApiResponse::perPage($request)),
            PiezaEnMostradorResource::class,
        );
    }
}
