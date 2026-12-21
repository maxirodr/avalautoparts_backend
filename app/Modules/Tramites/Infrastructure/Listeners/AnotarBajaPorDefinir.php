<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Listeners;

use App\Modules\Casos\Events\CasoVolvioALaBaja;
use App\Modules\Tramites\Domain\Models\BajaPorDefinir;

/**
 * **Sync**, con la decisión: el 08 que vuelve a la baja no puede quedar sin que nadie sepa que le falta el trámite.
 * No lo abre: lo decide supervisión, pero el tipo de baja lo elige administración (§6.3, §6.11).
 */
final class AnotarBajaPorDefinir
{
    public function handle(CasoVolvioALaBaja $evento): void
    {
        BajaPorDefinir::query()->firstOrCreate(
            ['caso_id' => $evento->casoId],
            ['created_by' => $evento->actorId, 'updated_by' => $evento->actorId],
        );
    }
}
