<?php

declare(strict_types=1);

namespace App\Modules\Casos\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Un movimiento del caso quedó registrado (§6.1). **Async**, después del commit: el aviso al tramitador de la compañía
 * sale solo si el movimiento quedó guardado.
 */
final readonly class HitoRegistrado implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $casoId,
        public string $casoUuid,
        public string $hitoUuid,
        public string $tipo,
        public ?int $actorId,
        public bool $avisar = true,
    ) {}
}
