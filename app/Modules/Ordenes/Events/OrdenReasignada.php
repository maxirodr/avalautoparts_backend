<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Events;

/** El supervisor le pasó la orden a otra persona, o la devolvió al equipo (personaId null). §6.5, C.5 «Reasignar». */
final readonly class OrdenReasignada
{
    public function __construct(
        public int $ordenId,
        public string $ordenUuid,
        public ?int $personaId,
        public ?int $actorId,
    ) {}
}
