<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas;

/** Los identificadores del trámite y del vehículo que trae la planilla (ADR-009 §2). */
final readonly class EncabezadoPlanilla
{
    public function __construct(
        public ?string $dominio = null,
        public ?string $certificadoBaja = null,
        public ?string $controlFormulario04d = null,
        public ?string $numeroTramite = null,
        public ?string $fecha = null,
        public ?DatosAutomotorPlanilla $automotor = null,
    ) {}
}
