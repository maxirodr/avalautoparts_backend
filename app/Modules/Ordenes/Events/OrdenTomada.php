<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Events;

/** Alguien del predio la tomó («la hago»): pasa a en desarme a su nombre. */
final readonly class OrdenTomada
{
    public function __construct(
        public int $ordenId,
        public string $ordenUuid,
        public int $casoId,
        public int $piezaId,
        public int $ubicacionId,
        public ?int $actorId,
    ) {}
}
