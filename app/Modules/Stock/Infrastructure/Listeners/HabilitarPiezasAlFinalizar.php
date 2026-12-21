<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Listeners;

use App\Modules\Stock\Application\Actions\HabilitarPiezasAction;
use App\Modules\Stock\Infrastructure\Jobs\ProyectarMostradorJob;
use App\Modules\Tramites\Events\TramiteFinalizado;
use Illuminate\Contracts\Queue\ShouldQueue;

/** En la cola, después del commit de Tramites (arquitectura §3). */
final class HabilitarPiezasAlFinalizar implements ShouldQueue
{
    public int $tries = 5;

    public function __construct(private readonly HabilitarPiezasAction $habilitar) {}

    public function handle(TramiteFinalizado $evento): void
    {
        $this->habilitar->execute($evento->casoId, $evento->actorId);
        dispatch(ProyectarMostradorJob::delVehiculo($evento->casoId));
    }
}
