<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Services;

use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use Carbon\CarbonImmutable;

/** Anota en la historia de la pieza cada cosa que le pasa, con quién y cuándo (§6.4, §5.2). */
final class HistorialDePieza
{
    public function anotar(
        Pieza $pieza,
        MaquinaPieza $maquina,
        ?string $desde,
        string $hacia,
        ?int $actorId,
        ?string $motivo = null,
        ?string $referenciaTipo = null,
        ?string $referenciaId = null,
        ?int $estanteriaDesdeId = null,
        ?int $estanteriaHaciaId = null,
    ): PiezaHistorial {
        return PiezaHistorial::query()->create([
            'pieza_id' => $pieza->id,
            'maquina' => $maquina,
            'desde' => $desde,
            'hacia' => $hacia,
            'motivo' => $motivo,
            'referencia_tipo' => $referenciaTipo,
            'referencia_id' => $referenciaId,
            'estanteria_desde_id' => $estanteriaDesdeId,
            'estanteria_hacia_id' => $estanteriaHaciaId,
            'created_at' => CarbonImmutable::now(),
            'created_by' => $actorId,
        ]);
    }
}
