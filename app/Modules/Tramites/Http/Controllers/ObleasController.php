<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Controllers;

use App\Modules\Tramites\Application\Actions\DiscardObleaAction;
use App\Modules\Tramites\Application\Actions\ReceiveObleasAction;
use App\Modules\Tramites\Application\Actions\RegisterCompraObleasAction;
use App\Modules\Tramites\Application\Queries\ObleasQuery;
use App\Modules\Tramites\Application\Queries\StockDeObleasQuery;
use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Models\CompraObleas;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Http\Requests\CompraObleasRequest;
use App\Modules\Tramites\Http\Requests\DenunciaObleaRequest;
use App\Modules\Tramites\Http\Requests\LleganObleasRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** El stock de obleas por número (§6.3). A propósito no hay cómo reasignar, duplicar ni corregir una oblea. */
final readonly class ObleasController
{
    public function __construct(private ObleasQuery $obleas) {}

    public function resumen(StockDeObleasQuery $stock): JsonResponse
    {
        return ApiResponse::success($stock->resumen());
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'estado' => ['nullable', Rule::enum(ObleaEstado::class)],
            'tipo' => ['nullable', Rule::enum(TipoOblea::class)],
            'buscar' => ['nullable', 'string', 'max:40'],
            'tramite' => ['nullable', 'uuid'],
        ]);
        $texto = static fn (string $campo): ?string => $request->filled($campo) ? $request->string($campo)->toString() : null;
        $pagina = $this->obleas->listar(
            ObleaEstado::tryFrom((string) $texto('estado')), TipoOblea::tryFrom((string) $texto('tipo')), $texto('buscar'), $texto('tramite'), ApiResponse::perPage($request),
        );

        return ApiResponse::paginated($pagina->setCollection(collect($this->obleas->filas($pagina->items()))));
    }

    public function paraPegar(Request $request): JsonResponse
    {
        $pagina = $this->obleas->paraPegar(ApiResponse::perPage($request));

        return ApiResponse::paginated($pagina->setCollection(collect($this->obleas->filas($pagina->items()))));
    }

    public function compras(Request $request): JsonResponse
    {
        $pagina = CompraObleas::query()->with('archivo')->orderByDesc('comprada_el')->orderByDesc('id')->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($pagina->through(self::compra(...)));
    }

    public function comprar(CompraObleasRequest $request, RegisterCompraObleasAction $registrar): JsonResponse
    {
        $compra = $registrar->execute($request->tipo(), $request->integer('cantidad'), $request->fecha(), $request->observacion(), $request->papel(), Actor::desde($request));

        return ApiResponse::created(self::compra($compra), 'Compra registrada.');
    }

    public function llegaron(LleganObleasRequest $request, string $compra, ReceiveObleasAction $recibir): JsonResponse
    {
        $actualizada = $recibir->execute($compra, $request->llegaron(), $request->fecha(), $request->boolean('confirmar'), Actor::desde($request));

        return ApiResponse::success(self::compra($actualizada), 'Las obleas ya están disponibles.');
    }

    public function perdida(Request $request, string $oblea, DiscardObleaAction $descartar): JsonResponse
    {
        $request->validate(['motivo' => ['required', 'string', 'max:255']], ['motivo.required' => 'Contanos qué pasó con la oblea.']);

        return $this->una($descartar->perdida($oblea, $request->string('motivo')->toString(), Actor::desde($request)), 'Quedó registrada.');
    }

    public function denunciar(DenunciaObleaRequest $request, string $oblea, DiscardObleaAction $descartar): JsonResponse
    {
        return $this->una($descartar->denunciar($oblea, $request->denuncia(), Actor::desde($request)), 'Denuncia adjuntada.');
    }

    private function una(Oblea $oblea, string $mensaje): JsonResponse
    {
        return ApiResponse::success($this->obleas->filas([$oblea])[0], $mensaje);
    }

    /** @return array<string, mixed> */
    private static function compra(CompraObleas $compra): array
    {
        return [
            'uuid' => $compra->uuid,
            'tipo' => $compra->tipo->value,
            'compradas' => $compra->cantidad_comprada,
            'comprada_el' => $compra->comprada_el->toDateString(),
            'llegaron' => (int) $compra->cantidad_llegada,
            'llegada_el' => $compra->llegada_el?->toDateString(),
            'observacion' => $compra->observacion,
            'comprobante_uuid' => $compra->archivo?->uuid,
        ];
    }
}
