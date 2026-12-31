<?php

declare(strict_types=1);

namespace App\Modules\Stock\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** El vehículo (o una parte del partido) quedó listo para compactar (§6.4): sigue en su lugar hasta que se lo llevan. */
final readonly class VehiculoMarcadoParaCompactar implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $compactacionId,
        public string $compactacionUuid,
        public int $casoId,
        public ?int $estructuraId,
        public ?int $actorId,
    ) {}
}
