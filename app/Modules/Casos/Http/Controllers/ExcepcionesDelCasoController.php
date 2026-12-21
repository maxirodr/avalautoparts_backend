<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Controllers;

use App\Modules\Avisos\Contracts\EnvioRegistrado;
use App\Modules\Avisos\Contracts\EnviosRegistrados;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Casos\Application\Actions\MarcarComplicadoAction;
use App\Modules\Casos\Application\Actions\PedirAnulacionAction;
use App\Modules\Casos\Application\Queries\FichaDelCasoQuery;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Http\Requests\MotivoRequest;
use App\Modules\Casos\Http\Resources\CasoResource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Lo que se sale del recorrido normal (§6.1): anular, marcar complicado y ver qué se le avisó al tramitador. */
final readonly class ExcepcionesDelCasoController
{
    public function __construct(private FichaDelCasoQuery $ficha) {}

    public function pedirAnulacion(MotivoRequest $request, string $caso, PedirAnulacionAction $pedir): JsonResponse
    {
        $resultado = $pedir->execute($caso, $request->motivo(), Actor::desde($request));

        return ApiResponse::created(
            new CasoResource($this->ficha->porUuid($caso)),
            $resultado->yaEstabaPedida ? 'La anulación ya estaba pedida y espera autorización.' : 'La anulación quedó pedida. Falta que la autoricen.',
        );
    }

    public function marcarComplicado(MotivoRequest $request, string $caso, MarcarComplicadoAction $complicado): JsonResponse
    {
        $complicado->marcar($caso, $request->motivo(), Actor::desde($request));

        return ApiResponse::success(new CasoResource($this->ficha->porUuid($caso)), 'El vehículo quedó como caso complicado: no se puede desarmar.');
    }

    public function levantarComplicado(Request $request, string $caso, MarcarComplicadoAction $complicado): JsonResponse
    {
        $motivo = $request->validate(['motivo' => ['nullable', 'string', 'max:255']])['motivo'] ?? null;
        $complicado->levantar($caso, is_string($motivo) ? $motivo : null, Actor::desde($request));

        return ApiResponse::success(new CasoResource($this->ficha->porUuid($caso)), 'Se levantó la marca de caso complicado.');
    }

    public function avisos(string $caso, EnviosRegistrados $envios): JsonResponse
    {
        $uuid = Caso::query()->where('uuid', $caso)->firstOrFail()->uuid;

        return ApiResponse::success(array_map(static fn (EnvioRegistrado $e): array => [
            'asunto' => $e->asunto,
            'cuerpo' => $e->cuerpo,
            'email' => $e->email,
            'estado' => $e->estado,
            'creado_at' => $e->creadoAt->toIso8601String(),
            'enviado_at' => $e->enviadoAt?->toIso8601String(),
        ], $envios->sobre(new SujetoDelAviso('caso', $uuid))));
    }
}
