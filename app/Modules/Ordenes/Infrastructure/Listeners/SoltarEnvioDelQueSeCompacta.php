<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Listeners;

use App\Modules\Ordenes\Application\Services\EnviosADesarme;
use App\Modules\Stock\Events\VehiculoMarcadoParaCompactar;

/** El vehículo que se marca listo para compactar «sale de la lista de vehículos para desarmar» (§6.4): ya no hay que llevarlo. */
final readonly class SoltarEnvioDelQueSeCompacta
{
    public function __construct(private EnviosADesarme $envios) {}

    public function handle(VehiculoMarcadoParaCompactar $evento): void
    {
        $this->envios->yaNoHaceFalta($evento->casoId, $evento->estructuraId, $evento->actorId);
    }
}
