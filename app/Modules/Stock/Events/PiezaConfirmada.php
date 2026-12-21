<?php

declare(strict_types=1);

namespace App\Modules\Stock\Events;

/** Alguien vio la pieza y la confirmó, o la descartó porque no está (§6.2, §10). `resultado`: confirmada o descartada. */
final readonly class PiezaConfirmada
{
    public function __construct(
        public int $piezaId,
        public ?int $casoId,
        public string $resultado,
        public ?int $actorId,
    ) {}
}
