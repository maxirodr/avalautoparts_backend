<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas;

use App\Modules\Tramites\Domain\Planillas\Pdf\DocumentoPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\PlanillaIlegible;

/** Prueba los parsers registrados y usa el primero que reconoce el documento. */
final readonly class SelectorParserPlanilla
{
    /** @param iterable<ParserPlanillaEnte> $parsers */
    public function __construct(private iterable $parsers) {}

    /** @throws PlanillaIlegible */
    public function parserPara(DocumentoPdf $documento): ParserPlanillaEnte
    {
        foreach ($this->parsers as $parser) {
            if ($parser->reconoce($documento)) {
                return $parser;
            }
        }

        throw PlanillaIlegible::formatoNoReconocido();
    }
}
