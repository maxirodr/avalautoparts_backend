<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Data;

use App\Modules\Casos08\Domain\Enums\EntePatente;

/** Dónde queda radicado el vehículo con una transferencia, y quién cobra ahí la patente (§6.11). */
final readonly class Radicacion
{
    public function __construct(
        public string $registro,
        public int $provinciaId,
        public EntePatente $ente,
    ) {}
}
