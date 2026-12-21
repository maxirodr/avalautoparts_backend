<?php

declare(strict_types=1);

namespace App\Modules\Casos\Events;

/** Se sumó una foto del vehículo o se volvió a encuadrar (§6.1). Lo escucha el mostrador, que muestra la primera. */
final readonly class FotosDelCasoCambiadas
{
    public function __construct(public int $casoId) {}
}
