<?php

declare(strict_types=1);

namespace App\Modules\Stock\Events;

/** Una pieza entró al stock (§6.4). Reproyecta la pieza en el mostrador (ADR-008 §2). */
final readonly class PiezaStockeada
{
    public function __construct(
        public int $piezaId,
        public ?int $casoId,
    ) {}
}
