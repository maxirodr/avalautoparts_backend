<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Http\Controllers;

use App\Modules\Ordenes\Application\Actions\ReasignarOrdenAction;
use App\Modules\Ordenes\Application\Queries\OpcionesDelPedido;
use App\Modules\Ordenes\Application\Queries\Presentador;
use App\Modules\Ordenes\Application\Services\Alcance;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Lo que el supervisor hace desde el tablero de órdenes (C.5, H-SUP-14): pasarle una orden trabada a otra persona. */
final readonly class TableroController
{
    public function __construct(
        private Alcance $alcance,
        private Presentador $presentador,
    ) {}

    /** A quién se le puede pasar una orden: las personas activas que toman órdenes. */
    public function personas(OpcionesDelPedido $opciones): JsonResponse
    {
        return ApiResponse::success($opciones->quienesDesarman());
    }

    public function reasignar(Request $request, string $orden, ReasignarOrdenAction $reasignar): JsonResponse
    {
        $request->validate(
            ['persona_uuid' => ['present', 'nullable', 'uuid']],
            ['persona_uuid.present' => 'Elegí a quién pasarle la orden, o dejala para el equipo.'],
        );
        $visible = $this->alcance->ordenes(Actor::desde($request))->where('uuid', $orden)->firstOrFail();
        $reasignada = $reasignar->execute($visible, $request->input('persona_uuid'), Actor::desde($request));

        return ApiResponse::success(
            $this->presentador->ordenes(new EloquentCollection([$reasignada]))[0],
            $reasignada->dirigida_a === null ? 'La orden volvió al equipo.' : 'Orden reasignada. Le avisamos a quien la recibe.',
        );
    }
}
