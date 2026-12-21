<?php

declare(strict_types=1);

namespace App\Modules\Predio\Infrastructure\Listeners;

use App\Modules\Casos\Events\TramoIniciado;
use App\Modules\Casos\Events\TramoTerminado;
use App\Modules\Predio\Application\Actions\SeguirViajeAction;

final readonly class SeguirElViaje
{
    public function __construct(private SeguirViajeAction $seguir) {}

    public function handle(TramoIniciado|TramoTerminado $evento): void
    {
        if ($evento instanceof TramoIniciado) {
            $this->seguir->salio($evento->casoId, $evento->origenUbicacionUuid, $evento->salidaAt, $evento->actorId);

            return;
        }

        $this->seguir->llego($evento->casoId, $evento->ubicacionUuid, $evento->llegadaAt, $evento->actorId);
    }
}
