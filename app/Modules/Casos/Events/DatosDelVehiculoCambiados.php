<?php

declare(strict_types=1);

namespace App\Modules\Casos\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Se corrigió algo de la ficha del vehículo (marca, modelo, año, versión, combustible; §6.1). Lo escucha el mostrador. */
final readonly class DatosDelVehiculoCambiados implements ShouldDispatchAfterCommit
{
    public function __construct(public int $casoId) {}
}
