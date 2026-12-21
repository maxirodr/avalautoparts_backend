<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

final readonly class PiezaPedidaData
{
    public function __construct(
        public string $piezaCatalogoUuid,
        public bool $recuperable,
    ) {}
}
