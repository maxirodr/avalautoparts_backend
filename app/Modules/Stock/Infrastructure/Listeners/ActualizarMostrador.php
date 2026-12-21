<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Listeners;

use App\Modules\Predio\Events\VehiculoUbicado;
use App\Modules\Stock\Events\PiezaConfirmada;
use App\Modules\Stock\Events\PiezaStockeada;
use App\Modules\Stock\Infrastructure\Jobs\ProyectarMostradorJob;
use App\Modules\Tramites\Events\ObleaAsignada;
use App\Modules\Tramites\Events\TramiteCambioDePaso;

/** Lo que cambia algo visible en el mostrador lo hace reproyectar, después del commit (ADR-008 §2). */
final class ActualizarMostrador
{
    public function handle(PiezaStockeada|PiezaConfirmada|VehiculoUbicado|ObleaAsignada|TramiteCambioDePaso $evento): void
    {
        if ($evento->casoId !== null) {
            dispatch(ProyectarMostradorJob::delVehiculo($evento->casoId));
        } elseif (! $evento instanceof VehiculoUbicado && ! $evento instanceof TramiteCambioDePaso) {
            dispatch(ProyectarMostradorJob::deLaPieza($evento->piezaId));
        }
    }
}
