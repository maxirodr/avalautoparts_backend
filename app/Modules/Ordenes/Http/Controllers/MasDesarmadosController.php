<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Http\Controllers;

use App\Modules\Ordenes\Contracts\VehiculoMasDesarmado;
use App\Modules\Ordenes\Contracts\VehiculosMasDesarmados;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** La lista de los vehículos más desarmados (§6.5, E2-ORD-12): el sistema pone los datos; decide quien supervisa. */
final readonly class MasDesarmadosController
{
    public function index(Request $request, VehiculosMasDesarmados $masDesarmados): JsonResponse
    {
        $pagina = max(1, $request->integer('page', 1));
        $porPagina = ApiResponse::perPage($request);
        $lista = $masDesarmados->lista($pagina, $porPagina);

        return ApiResponse::paginated(new LengthAwarePaginator(
            array_map(static fn (VehiculoMasDesarmado $v): array => $v->aArray(), $lista['vehiculos']),
            $lista['total'], $porPagina, $pagina,
        ));
    }
}
