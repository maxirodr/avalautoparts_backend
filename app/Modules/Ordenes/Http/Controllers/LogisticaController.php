<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Http\Controllers;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Ordenes\Application\Actions\MandarADesarmarAction;
use App\Modules\Ordenes\Application\Queries\LogisticaDeVehiculos;
use App\Modules\Ordenes\Domain\Enums\EstadoEnvioADesarme;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Lo que la pantalla de logística (§6.1, E2-CAS-01) le pide a las órdenes: cuánto le queda por desarmar a cada vehículo
 * con sus pedidos a las grúas, y mandarlo al desarme de interior. Los vehículos y los lugares libres los sigue dando
 * Casos; compactar, Stock: Casos no conoce ni las piezas ni las órdenes (dudas.md DN-110, DN-115).
 */
final readonly class LogisticaController
{
    public const int VEHICULOS_POR_PEDIDO = 50;

    public const int NOTA_MAXIMA = 500;

    public function __construct(
        private CasoLookup $casos,
        private LogisticaDeVehiculos $logistica,
    ) {}

    public function vehiculos(Request $request): JsonResponse
    {
        $request->validate([
            'casos' => ['required', 'array', 'min:1', 'max:'.self::VEHICULOS_POR_PEDIDO],
            'casos.*' => ['uuid', 'distinct'],
        ], [
            'casos.required' => 'Decí de qué vehículos.',
            'casos.max' => 'Se pueden pedir hasta '.self::VEHICULOS_POR_PEDIDO.' vehículos por vez.',
            'casos.*.uuid' => 'Uno de los vehículos no es válido.',
        ]);

        $casos = [];
        foreach ((array) $request->input('casos') as $uuid) {
            $caso = $this->casos->porUuid(mb_strtolower((string) $uuid));
            if ($caso !== null) {
                $casos[] = $caso;
            }
        }

        return ApiResponse::success($this->logistica->de($casos));
    }

    public function mandarADesarmar(Request $request, string $caso, MandarADesarmarAction $mandar): JsonResponse
    {
        $request->validate([
            'estructura' => ['nullable', 'uuid'],
            'nota' => ['nullable', 'string', 'max:'.self::NOTA_MAXIMA],
        ], [
            'estructura.uuid' => 'Esa parte del vehículo no es válida.',
            'nota.max' => 'La nota no puede tener más de '.self::NOTA_MAXIMA.' caracteres.',
        ]);
        $resumen = $this->casos->porUuid(mb_strtolower($caso)) ?? throw new NotFoundHttpException;

        $envio = $mandar->execute(
            $resumen->id,
            $request->filled('estructura') ? mb_strtolower($request->string('estructura')->toString()) : null,
            $request->filled('nota') ? $request->string('nota')->toString() : null,
            Actor::desde($request),
        );

        return ApiResponse::success($this->logistica->de([$resumen])[0], $envio->estado === EstadoEnvioADesarme::Cumplido
            ? 'El vehículo ya está donde se hace el desarme de interior: quedó registrado.'
            : 'Quedó mandado al desarme de interior. Se generó el pedido a las grúas para llevarlo.');
    }
}
