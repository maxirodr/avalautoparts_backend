<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Controllers;

use App\Modules\Tramites\Application\Actions\ImportFechasFinAction;
use App\Modules\Tramites\Application\Actions\RequestTramiteUrgenteAction;
use App\Modules\Tramites\Application\Data\ResultadoDelListado;
use App\Modules\Tramites\Application\Queries\BajasPorDefinirQuery;
use App\Modules\Tramites\Application\Queries\BandejaDeTramitesQuery;
use App\Modules\Tramites\Application\Queries\ReenviosQuery;
use App\Modules\Tramites\Domain\Enums\ColaDeTramites;
use App\Modules\Tramites\Http\Requests\ListadoDelDiaRequest;
use App\Modules\Tramites\Http\Requests\PedidoUrgenteRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Seguir los trámites sin que ninguno se postergue (§6.3, C.2): la bandeja, los reiterativos, el listado del día y los urgentes. */
final readonly class SeguimientoController
{
    public function totales(BandejaDeTramitesQuery $bandeja): JsonResponse
    {
        return ApiResponse::success($bandeja->totales());
    }

    public function bandeja(Request $request, BandejaDeTramitesQuery $bandeja): JsonResponse
    {
        $request->validate(['cola' => ['required', Rule::enum(ColaDeTramites::class)], 'buscar' => ['nullable', 'string', 'max:20']]);
        $buscar = trim($request->string('buscar')->toString());
        $pagina = $bandeja->listar(ColaDeTramites::from($request->string('cola')->toString()), $buscar === '' ? null : $buscar, ApiResponse::perPage($request));

        return ApiResponse::paginated($pagina->setCollection(collect($bandeja->filas($pagina->items()))));
    }

    public function porDefinir(BajasPorDefinirQuery $bajas): JsonResponse
    {
        return ApiResponse::success($bajas->listar());
    }

    public function reenvios(Request $request, ReenviosQuery $reenvios): JsonResponse
    {
        $pagina = $reenvios->listar(ApiResponse::perPage($request));

        return ApiResponse::paginated($pagina->setCollection(collect($reenvios->filas($pagina->items()))));
    }

    public function listadoDelDia(ListadoDelDiaRequest $request, ImportFechasFinAction $importar): JsonResponse
    {
        $renglones = $importar->execute($request->ruta(), $request->extension(), Actor::desde($request));
        $cargadas = count(array_filter($renglones, static fn (ResultadoDelListado $r): bool => $r->resultado === ResultadoDelListado::CARGADA));

        return ApiResponse::success([
            'cargadas' => $cargadas,
            'renglones' => array_map(static fn (ResultadoDelListado $r): array => [
                'fila' => $r->fila,
                'dominio' => $r->dominio,
                'fecha' => $r->fecha,
                'resultado' => $r->resultado,
                'tramite_uuid' => $r->tramiteUuid,
                'fecha_cargada' => $r->fechaCargada,
            ], $renglones),
        ], $cargadas === 1 ? 'Se cargó 1 fecha con su alarma.' : "Se cargaron {$cargadas} fechas con sus alarmas.");
    }

    public function pedirUrgente(PedidoUrgenteRequest $request, RequestTramiteUrgenteAction $pedir): JsonResponse
    {
        $pedido = $pedir->execute($request->integer('rp'), $request->motivo(), Actor::desde($request));

        return ApiResponse::created(['uuid' => $pedido->uuid, 'pedido_at' => $pedido->created_at->toIso8601String()], 'Le avisamos a administración. Cuando esté finalizado, te avisamos.');
    }
}
