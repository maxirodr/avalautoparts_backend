<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Listeners;

use App\Modules\Casos\Application\Services\HitosDelCaso;
use App\Modules\Casos\Application\Services\RecorridoDelCaso;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Predio\Events\VehiculoRecibido;
use Carbon\CarbonImmutable;

/**
 * La recepción confirma que el vehículo llegó (§6.1, §6.2): queda el movimiento, con su aviso, y se termina el tramo
 * que venía haciendo. **Sync**, en la transacción de la recepción.
 */
final readonly class RegistrarLlegadaAlPredio
{
    public function __construct(
        private HitosDelCaso $hitos,
        private RecorridoDelCaso $recorrido,
    ) {}

    public function handle(VehiculoRecibido $evento): void
    {
        $caso = Caso::query()->whereKey($evento->casoId)->lockForUpdate()->firstOrFail();

        if (! $caso->estado->esDeTrabajo()) {
            return;
        }

        $this->recorrido->terminarElTramoEnViaje($caso, CarbonImmutable::now()->utc(), $evento->actorId);
        $this->hitos->registrar($caso, TipoHito::Llegada, null, null, $evento->actorId);
    }
}
