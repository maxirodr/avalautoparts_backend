<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * El ente finalizó la baja (semáforo azul, §6.3): desde acá el sistema hace el resto solo. Stock habilita las piezas
 * que el ente autorizó. Después del commit; los consumidores son idempotentes.
 */
final readonly class TramiteFinalizado implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $casoId,
        public string $tramiteUuid,
        public ?int $actorId,
    ) {}
}
