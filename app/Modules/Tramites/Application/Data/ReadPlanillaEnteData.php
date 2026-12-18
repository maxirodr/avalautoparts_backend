<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Data;

/** El PDF de la planilla del ente ya guardado (ADR-007), listo para leer. */
final readonly class ReadPlanillaEnteData
{
    public function __construct(public string $rutaArchivo) {}
}
