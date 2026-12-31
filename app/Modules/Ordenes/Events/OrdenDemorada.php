<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Events;

/** La orden sigue abierta pasado el tiempo configurado desde que se pidió (§6.5). Se publica una vez por orden. */
final readonly class OrdenDemorada
{
    public function __construct(
        public int $ordenId,
        public string $ordenUuid,
        public int $vendedorId,
    ) {}
}
