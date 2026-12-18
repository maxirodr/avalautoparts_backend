<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas;

/**
 * Lo que se leyó de la planilla, sin aplicar nada (ADR-009 §4 "Leer").
 * `textoSinUbicar`: texto de la tabla que no se pudo asociar a ningún número (para el informe).
 */
final readonly class PlanillaLeida
{
    /**
     * @param  list<RenglonPlanilla>  $renglones
     * @param  list<string>  $textoSinUbicar
     */
    public function __construct(
        public TipoPlanillaEnte $tipo,
        public EncabezadoPlanilla $encabezado,
        public array $renglones,
        public array $textoSinUbicar,
        public int $paginas,
    ) {}
}
