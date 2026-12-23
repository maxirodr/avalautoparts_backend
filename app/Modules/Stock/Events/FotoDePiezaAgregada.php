<?php

declare(strict_types=1);

namespace App\Modules\Stock\Events;

final readonly class FotoDePiezaAgregada
{
    public function __construct(
        public int $piezaId,
        public ?int $casoId,
    ) {}
}
