<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Http\Controllers;

use App\Modules\Avisos\Application\Actions\MarcarAvisoLeidoAction;
use App\Modules\Avisos\Application\Queries\BandejaQuery;
use App\Modules\Avisos\Http\Resources\AvisoDeBandejaResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** La bandeja de avisos de la propia persona (§4, C.0). Solo ve y marca los suyos. */
final readonly class MisAvisosController
{
    private const int ULTIMOS_DEL_RESUMEN = 5;

    public function __construct(private BandejaQuery $bandeja) {}

    public function index(Request $request): JsonResponse
    {
        $avisos = $this->bandeja->de(Actor::desde($request)->userId(), $request->boolean('no_leidos'))
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($avisos, AvisoDeBandejaResource::class);
    }

    /** Lo que consulta la pantalla cada 30 segundos (ADR-006 §6): con ETag, 304 si no cambió nada. */
    public function resumen(Request $request): Response
    {
        $userId = Actor::desde($request)->userId();
        $etag = '"'.$this->bandeja->huella($userId).'"';

        if (in_array($etag, $request->getETags(), true)) {
            return response()->noContent(Response::HTTP_NOT_MODIFIED)->setEtag(trim($etag, '"'));
        }

        $ultimos = $this->bandeja->de($userId)->limit(self::ULTIMOS_DEL_RESUMEN)->get();

        return ApiResponse::success([
            'no_leidos' => $this->bandeja->noLeidos($userId),
            'ultimos' => AvisoDeBandejaResource::collection($ultimos)->resolve($request),
        ])->setEtag(trim($etag, '"'));
    }

    public function leer(Request $request, string $aviso, MarcarAvisoLeidoAction $marcar): JsonResponse
    {
        $marcar->uno(Actor::desde($request)->userId(), $aviso);

        return ApiResponse::success(null, 'Aviso leído.');
    }

    public function leerTodos(Request $request, MarcarAvisoLeidoAction $marcar): JsonResponse
    {
        $cantidad = $marcar->todos(Actor::desde($request)->userId());

        return ApiResponse::success(['marcados' => $cantidad], 'Marcaste todos tus avisos como leídos.');
    }
}
