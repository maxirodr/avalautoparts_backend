<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Lectura;

use App\Modules\Tramites\Domain\Planillas\PlanillaLeida;

/** El resultado de leer una planilla: cada renglón en su grupo, y los avisos de la planilla. */
final readonly class InformeLectura
{
    /**
     * @param  list<RenglonInforme>  $renglones  en el orden de la planilla
     * @param  list<AvisoLectura>  $avisos
     */
    public function __construct(
        public PlanillaLeida $planilla,
        public array $renglones,
        public array $avisos,
    ) {}

    /** @return list<RenglonInforme> */
    public function con(EstadoRenglon $estado): array
    {
        return array_values(array_filter(
            $this->renglones,
            static fn (RenglonInforme $renglon): bool => $renglon->estado() === $estado,
        ));
    }

    public function cantidad(EstadoRenglon $estado): int
    {
        return count($this->con($estado));
    }
}
