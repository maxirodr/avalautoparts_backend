<?php

declare(strict_types=1);

namespace App\Modules\Casos\Events;

/**
 * Un 08 antieconómico volvió al circuito de baja (§6.11). **Sync**: Tramites lo deja esperando su tipo de baja en la
 * misma transacción. El evento no trae el tipo: esto lo decide supervisión y el tipo lo elige administración después.
 */
final readonly class CasoVolvioALaBaja
{
    public function __construct(
        public int $casoId,
        public string $casoUuid,
        public int $actorId,
    ) {}
}
