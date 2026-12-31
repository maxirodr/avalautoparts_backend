<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Listeners;

use App\Modules\Ordenes\Application\Services\EnviosADesarme;
use App\Modules\Predio\Events\VehiculoUbicado;

/** El vehículo mandado al desarme de interior cambió de lugar (§6.1): si ya está donde se hace, el envío se cumple solo. */
final readonly class CumplirEnvioAlLlegar
{
    public function __construct(private EnviosADesarme $envios) {}

    public function handle(VehiculoUbicado $evento): void
    {
        $this->envios->alMoverse($evento->casoId, $evento->actorId);
    }
}
