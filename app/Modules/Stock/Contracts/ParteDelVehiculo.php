<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/**
 * Una parte del vehículo partido (§6.4, D-281): `tipo` es `chasis` o `cabina`. `guardada` es false cuando ya se
 * compactó o se vendió. `compactacion`: `esperando_autorizacion`, `marcada` o `retirada`; null si nadie la marcó.
 */
final readonly class ParteDelVehiculo
{
    public function __construct(
        public int $id,
        public string $uuid,
        public string $tipo,
        public bool $guardada,
        public ?string $compactacion,
    ) {}
}
