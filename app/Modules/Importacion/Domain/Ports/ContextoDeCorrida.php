<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Ports;

/** De qué corrida es la fila que se aplica: el predio elegido ("predio por predio", §10) y quién la confirmó. */
final readonly class ContextoDeCorrida
{
    public function __construct(
        public int $importacionId,
        public ?int $ubicacionId = null,
        public ?int $actorId = null,
    ) {}
}
