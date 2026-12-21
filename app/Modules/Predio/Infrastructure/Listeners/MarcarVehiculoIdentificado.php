<?php

declare(strict_types=1);

namespace App\Modules\Predio\Infrastructure\Listeners;

use App\Modules\Casos\Events\CasoRegistrado;
use App\Modules\Predio\Domain\Models\Recepcion;
use App\Modules\Predio\Events\VehiculoIdentificado;
use Carbon\CarbonImmutable;

/** El "por identificar" que administración completó conserva todo lo registrado y deja de estar sin identificar (§6.2). */
final class MarcarVehiculoIdentificado
{
    public function handle(CasoRegistrado $evento): void
    {
        $recepcion = Recepcion::query()
            ->where('caso_id', $evento->casoId)
            ->where('por_identificar', true)
            ->whereNull('identificada_at')
            ->lockForUpdate()
            ->first();

        if ($recepcion === null) {
            return;
        }

        $recepcion->forceFill(['identificada_at' => CarbonImmutable::now(), 'updated_by' => $evento->actorId])->save();

        event(new VehiculoIdentificado($evento->casoId, $recepcion->uuid, $evento->actorId));
    }
}
