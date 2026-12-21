<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Controllers;

use App\Modules\Casos\Application\Actions\ConfirmarOrdenPagoAction;
use App\Modules\Casos\Application\Actions\GastosDelCasoAction;
use App\Modules\Casos\Application\Actions\GuardarFacturaAction;
use App\Modules\Casos\Application\Actions\RegistrarCostoAction;
use App\Modules\Casos\Application\Queries\FichaDelCasoQuery;
use App\Modules\Casos\Application\Queries\PagosQuery;
use App\Modules\Casos\Http\Requests\CostoRequest;
use App\Modules\Casos\Http\Requests\FacturaRequest;
use App\Modules\Casos\Http\Requests\GastoRequest;
use App\Modules\Casos\Http\Requests\OrdenPagoRequest;
use App\Modules\Casos\Http\Resources\CasoResource;
use App\Modules\Casos\Http\Resources\FacturaResource;
use App\Modules\Casos\Http\Resources\OrdenPagoResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** La plata del vehículo (§6.1): costo, estado de pago, facturas del proveedor, órdenes de pago y gastos. */
final readonly class PagosController
{
    public function __construct(
        private FichaDelCasoQuery $ficha,
        private PagosQuery $pagos,
    ) {}

    public function guardarCosto(CostoRequest $request, string $caso, RegistrarCostoAction $registrar): JsonResponse
    {
        $registrar->execute($caso, $request->datos(), Actor::desde($request)->userId());

        return $this->fichaDe($caso, 'El costo quedó guardado.');
    }

    public function agregarGasto(GastoRequest $request, string $caso, GastosDelCasoAction $gastos): JsonResponse
    {
        $gastos->agregar(
            $caso,
            $request->tipo(),
            $request->string('concepto')->trim()->toString(),
            $request->integer('importe'),
            $request->fecha(),
            $request->comprobante(),
            Actor::desde($request)->userId(),
        );

        return $this->fichaDe($caso, 'El gasto quedó guardado.');
    }

    public function quitarGasto(Request $request, string $caso, string $gasto, GastosDelCasoAction $gastos): JsonResponse
    {
        $gastos->quitar($caso, $gasto, Actor::desde($request));

        return $this->fichaDe($caso, 'El gasto se quitó.');
    }

    public function facturas(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'compania' => ['nullable', 'uuid'], 'impagas' => ['nullable', 'boolean'], 'buscar' => ['nullable', 'string', 'max:20'],
        ]);

        return ApiResponse::paginated(
            $this->pagos->facturas($filtros['compania'] ?? null, $request->boolean('impagas'), $filtros['buscar'] ?? null)->paginate(ApiResponse::perPage($request)),
            FacturaResource::class,
        );
    }

    public function crearFactura(FacturaRequest $request, GuardarFacturaAction $guardar): JsonResponse
    {
        $factura = $guardar->execute(null, $request->datos(), $request->imagen(), Actor::desde($request)->userId());

        return ApiResponse::created(new FacturaResource($factura->load(FacturaResource::CARGA)), 'La factura quedó cargada.');
    }

    public function editarFactura(FacturaRequest $request, string $factura, GuardarFacturaAction $guardar): JsonResponse
    {
        $guardada = $guardar->execute($factura, $request->datos(), $request->imagen(), Actor::desde($request)->userId());

        return ApiResponse::success(new FacturaResource($guardada->load(FacturaResource::CARGA)), 'La factura quedó corregida.');
    }

    public function ordenes(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->pagos->ordenes()->paginate(ApiResponse::perPage($request)), OrdenPagoResource::class);
    }

    public function confirmarOrden(OrdenPagoRequest $request, ConfirmarOrdenPagoAction $confirmar): JsonResponse
    {
        $orden = $confirmar->execute(
            $request->string('uuid')->lower()->toString(),
            $request->facturas(),
            $request->fecha(),
            $request->string('medio')->trim()->toString(),
            $request->comprobante(),
            Actor::desde($request)->userId(),
        );

        return ApiResponse::created(new OrdenPagoResource($orden->load(OrdenPagoResource::CARGA)), "Orden de pago {$orden->numero} confirmada.");
    }

    private function fichaDe(string $caso, string $mensaje): JsonResponse
    {
        return ApiResponse::success(new CasoResource($this->ficha->porUuid($caso)), $mensaje);
    }
}
