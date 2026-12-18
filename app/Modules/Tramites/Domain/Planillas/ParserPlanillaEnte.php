<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas;

use App\Modules\Tramites\Domain\Planillas\Pdf\DocumentoPdf;

/** Un parser por formato de planilla del ente (ADR-009 §2). Si el ente cambia el formato, se agrega uno. */
interface ParserPlanillaEnte
{
    /** Por el título y la forma del encabezado. */
    public function reconoce(DocumentoPdf $documento): bool;

    public function leer(DocumentoPdf $documento): PlanillaLeida;
}
