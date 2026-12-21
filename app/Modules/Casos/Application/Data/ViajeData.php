<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Data;

/** Quién lo lleva, cuánto cuesta (centavos) y el comentario: igual para un tramo suelto y para una batea. */
final readonly class ViajeData
{
    public function __construct(
        public ?string $transporteUuid,
        public bool $gruaPropia,
        public ?string $chofer,
        public ?int $costo,
        public ?string $comentario,
    ) {}
}
