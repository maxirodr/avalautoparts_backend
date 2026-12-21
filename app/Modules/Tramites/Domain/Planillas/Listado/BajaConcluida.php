<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Listado;

use Carbon\CarbonImmutable;

/** Un renglón del listado diario del ente: qué dominio terminó su baja y cuándo. Sin fecha si no se pudo leer. */
final readonly class BajaConcluida
{
    public function __construct(
        public int $fila,
        public string $dominio,
        public ?CarbonImmutable $fechaFin,
    ) {}
}
