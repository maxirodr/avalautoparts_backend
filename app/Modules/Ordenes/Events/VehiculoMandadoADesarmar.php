<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Logística mandó el vehículo (o una parte del partido) al desarme de interior (§6.1). */
final readonly class VehiculoMandadoADesarmar implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $envioId,
        public string $envioUuid,
        public int $casoId,
        public ?int $estructuraId,
        public ?int $actorId,
    ) {}
}
