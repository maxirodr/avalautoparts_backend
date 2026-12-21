<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\CasoEstadoHistorial;
use App\Modules\Casos\Events\CasoEstadoCambiado;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Cambia el estado del caso dentro de la transacción de quien llama: valida la transición (`CasoEstado`), deja la
 * fila de historial con quién y cuándo, y publica `CasoEstadoCambiado` (después del commit).
 */
final readonly class CambioDeEstadoCaso
{
    public function __construct(private Dispatcher $eventos) {}

    public function aplicar(Caso $caso, CasoEstado $hacia, ?int $actorId, ?string $motivo = null, ?int $autorizacionId = null): void
    {
        $desde = $caso->estado;

        if (! $desde->puedePasarA($hacia)) {
            throw new ReglaDeNegocioException(
                'caso_transicion_invalida',
                "Un caso {$this->palabra($desde)} no puede pasar a {$this->palabra($hacia)}.",
            );
        }

        $caso->estado = $hacia;
        $caso->estado_desde_at = now();
        $caso->updated_by = $actorId;
        $caso->save();

        CasoEstadoHistorial::query()->create([
            'caso_id' => $caso->id,
            'estado_desde' => $desde,
            'estado_hacia' => $hacia,
            'motivo' => $motivo,
            'autorizacion_id' => $autorizacionId,
            'created_by' => $actorId,
        ]);

        $this->eventos->dispatch(new CasoEstadoCambiado($caso->id, $caso->uuid, $desde->value, $hacia->value, $actorId));
    }

    private function palabra(CasoEstado $estado): string
    {
        return mb_strtolower($estado->etiquetaInicial());
    }
}
