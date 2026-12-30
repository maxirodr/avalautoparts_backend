<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/** Una pieza en stock que puede ser la que se vendió por el sistema viejo (E1-IMP-07). */
final readonly class PiezaDisponible
{
    public function __construct(
        public int $id,
        public string $uuid,
        public ?int $rp,
        public int $piezaCatalogoId,
        public string $estadoComercial,
        public ?string $estanteria = null,
    ) {}
}
