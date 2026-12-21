<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Data;

use App\Modules\Predio\Domain\Enums\TipoDiferencia;

/** Lo que el receptor marcó como faltante o roto. `quedan` = cuántas buenas llegaron ("dos cubiertas y no cinco"). */
final readonly class DiferenciaMarcada
{
    public function __construct(
        public string $piezaUuid,
        public TipoDiferencia $tipo,
        public int $cantidad = 1,
        public int $quedan = 0,
        public ?string $comentario = null,
    ) {}
}
