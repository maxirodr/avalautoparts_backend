<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas;

/** Una pieza de la planilla, tal como está impresa: su descripción y su número de oblea. */
final readonly class RenglonPlanilla
{
    public function __construct(
        public string $descripcionOriginal,
        public string $numeroOriginal,
        public int $pagina,
    ) {}
}
