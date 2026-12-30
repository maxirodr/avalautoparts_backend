<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

final readonly class CasoMigradoRegistrado
{
    public function __construct(
        public int $casoId,
        /** false: ya estaba (otra corrida o el mismo RP en otro archivo) y no se tocó. */
        public bool $creado,
    ) {}
}
