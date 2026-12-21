<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Un dato que en la ficha dice una cosa y en la planilla del ente otra: se muestra, no se pisa (§6.3). */
final readonly class DiferenciaConLaFicha
{
    public function __construct(
        public string $campo,
        public string $enLaFicha,
        public string $enLaPlanilla,
    ) {}
}
