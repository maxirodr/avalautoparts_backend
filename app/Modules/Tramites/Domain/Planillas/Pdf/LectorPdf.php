<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Pdf;

/** Puerto: extrae el texto con coordenadas de un PDF (ADR-009 §1). Lo implementa poppler en Infrastructure. */
interface LectorPdf
{
    /** @throws PlanillaIlegible */
    public function leer(string $rutaArchivo): DocumentoPdf;
}
