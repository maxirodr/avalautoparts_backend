<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\UbicacionResumen;
use App\Modules\Stock\Application\Actions\ArmarRemitoAction;
use App\Modules\Stock\Application\Actions\DespacharRemitoAction;
use App\Modules\Stock\Application\Actions\RecibirRemitoAction;
use App\Modules\Stock\Application\Queries\RemitosQuery;
use App\Modules\Stock\Domain\Models\RemitoInterno;
use App\Modules\Stock\Http\Requests\ArmarRemitoRequest;
use App\Modules\Stock\Http\Requests\RecibirPiezasRequest;
use App\Modules\Stock\Http\Requests\RecibirRemitoRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** El movimiento entre sucursales con su remito interno (§6.4, C.4, E2-STK-03). */
final readonly class RemitosController
{
    public function __construct(
        private RemitosQuery $remitos,
        private Ubicaciones $ubicaciones,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['direccion' => ['nullable', Rule::in(['salen', 'llegan'])], 'ubicacion' => ['nullable', 'uuid']]);
        $ubicacion = $request->filled('ubicacion') ? $this->ubicacion($request->string('ubicacion')->toString()) : null;
        $direccion = $request->filled('direccion') ? $request->string('direccion')->toString() : null;

        return ApiResponse::paginated($this->remitos->listado($direccion, $ubicacion?->id, ApiResponse::perPage($request)));
    }

    /** De dónde a dónde se puede mandar: las ubicaciones propias en uso. */
    public function opciones(): JsonResponse
    {
        return ApiResponse::success(['ubicaciones' => array_map(
            static fn (UbicacionResumen $u): array => ['uuid' => $u->uuid, 'nombre' => $u->nombre],
            $this->ubicaciones->propiasActivas(),
        )]);
    }

    public function show(RemitoInterno $remito): JsonResponse
    {
        return ApiResponse::success($this->remitos->detalle($remito));
    }

    /** Qué se puede mandar desde ese lugar, si se quiere por el RP del vehículo. */
    public function piezasParaMover(Request $request): JsonResponse
    {
        $request->validate(['origen' => ['required', 'uuid'], 'rp' => ['nullable', 'integer', 'min:1']], ['origen.required' => 'Elegí de dónde sale.']);
        $origen = $this->ubicacion($request->string('origen')->toString());

        return ApiResponse::success($this->remitos->paraMover($origen->id, $request->filled('rp') ? $request->integer('rp') : null));
    }

    public function store(ArmarRemitoRequest $request, ArmarRemitoAction $armar): JsonResponse
    {
        $origen = $this->ubicacion($request->string('origen')->toString());
        $destino = $this->ubicacion($request->string('destino')->toString());
        $remito = $armar->crear(mb_strtolower($request->string('uuid')->toString()), $origen->id, $destino->id, $request->piezas(), Actor::desde($request)->userId());

        return ApiResponse::created($this->remitos->detalle($remito), 'Remito armado: queda en preparación hasta que se despache.');
    }

    public function cambiarPiezas(RecibirPiezasRequest $request, RemitoInterno $remito, ArmarRemitoAction $armar): JsonResponse
    {
        $remito = $armar->cambiarPiezas($remito, $request->piezas(), Actor::desde($request)->userId());

        return ApiResponse::success($this->remitos->detalle($remito), 'Piezas del remito actualizadas.');
    }

    public function descartar(RemitoInterno $remito, ArmarRemitoAction $armar): JsonResponse
    {
        $armar->descartar($remito);

        return ApiResponse::success(['uuid' => $remito->uuid], 'Remito descartado: las piezas siguen donde estaban.');
    }

    public function despachar(Request $request, RemitoInterno $remito, DespacharRemitoAction $despachar): JsonResponse
    {
        $remito = $despachar->execute($remito, Actor::desde($request)->userId());

        return ApiResponse::success($this->remitos->detalle($remito), "Remito {$remito->etiqueta()} generado: las piezas salieron.");
    }

    public function recibir(RecibirRemitoRequest $request, RemitoInterno $remito, RecibirRemitoAction $recibir): JsonResponse
    {
        $remito = $recibir->execute($remito, $request->lineas(), Actor::desde($request)->userId());

        return ApiResponse::success($this->remitos->detalle($remito), 'Recepción confirmada.');
    }

    private function ubicacion(string $uuid): UbicacionResumen
    {
        return $this->ubicaciones->porUuid($uuid) ?? throw new NotFoundHttpException;
    }
}
