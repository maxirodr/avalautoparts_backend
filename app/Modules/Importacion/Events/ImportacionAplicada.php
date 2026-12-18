<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Events;

/** Una corrida terminó de aplicarse (arquitectura §4 · Importacion). */
final readonly class ImportacionAplicada
{
    public function __construct(
        public string $importacionUuid,
        public string $tipo,
        public int $filasAplicadas,
        public int $filasRechazadas,
    ) {}
}
