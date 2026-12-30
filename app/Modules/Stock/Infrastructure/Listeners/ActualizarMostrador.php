<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Listeners;

use App\Modules\Casos\Events\DatosDelVehiculoCambiados;
use App\Modules\Casos\Events\FotosDelCasoCambiadas;
use App\Modules\Predio\Events\VehiculoUbicado;
use App\Modules\Stock\Events\EstadoComercialDePiezaCambiado;
use App\Modules\Stock\Events\FotoDePiezaAgregada;
use App\Modules\Stock\Events\PiezaConfirmada;
use App\Modules\Stock\Events\PiezaMovida;
use App\Modules\Stock\Events\PiezaStockeada;
use App\Modules\Stock\Infrastructure\Jobs\ProyectarMostradorJob;
use App\Modules\Tramites\Events\ObleaAsignada;
use App\Modules\Tramites\Events\TramiteCambioDePaso;

/** Lo que cambia algo visible en el mostrador lo hace reproyectar, después del commit (ADR-008 §2). */
final class ActualizarMostrador
{
    public function handle(PiezaStockeada|PiezaMovida|PiezaConfirmada|EstadoComercialDePiezaCambiado|FotoDePiezaAgregada|VehiculoUbicado|ObleaAsignada|FotosDelCasoCambiadas|DatosDelVehiculoCambiados|TramiteCambioDePaso $evento): void
    {
        if ($evento->casoId !== null) {
            dispatch(ProyectarMostradorJob::delVehiculo($evento->casoId));
        } elseif ($evento instanceof PiezaStockeada || $evento instanceof PiezaMovida || $evento instanceof PiezaConfirmada || $evento instanceof EstadoComercialDePiezaCambiado || $evento instanceof FotoDePiezaAgregada || $evento instanceof ObleaAsignada) {
            dispatch(ProyectarMostradorJob::deLaPieza($evento->piezaId));
        }
    }
}
