<?php

declare(strict_types=1);

namespace App\Modules\Casos\Events;

/**
 * Un 08 antieconómico volvió al circuito de baja (§6.11). **Sync**: Tramites abre su trámite en la misma transacción.
 * El tipo de baja lo elige administración: el 08 no trae uno.
 */
final readonly class CasoVolvioALaBaja
{
    public function __construct(
        public int $casoId,
        public string $casoUuid,
        public int $actorId,
    ) {}
}
