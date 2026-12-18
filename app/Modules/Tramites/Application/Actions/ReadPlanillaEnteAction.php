<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Data\ReadPlanillaEnteData;
use App\Modules\Tramites\Application\Queries\IndiceCatalogoQuery;
use App\Modules\Tramites\Domain\Planillas\Lectura\ArmarInformeLectura;
use App\Modules\Tramites\Domain\Planillas\Lectura\InformeLectura;
use App\Modules\Tramites\Domain\Planillas\Pdf\LectorPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\PlanillaIlegible;
use App\Modules\Tramites\Domain\Planillas\SelectorParserPlanilla;

/**
 * Lee la planilla del ente (ADR-009 §4 "Leer" + las validaciones propias de Tramites): extrae el
 * texto con coordenadas, elige el parser por formato, empareja cada número con su descripción y
 * busca la pieza del catálogo. No aplica nada: devuelve el informe para la previsualización.
 */
final readonly class ReadPlanillaEnteAction
{
    public function __construct(
        private LectorPdf $lector,
        private SelectorParserPlanilla $selector,
        private IndiceCatalogoQuery $catalogo,
        private ArmarInformeLectura $informe,
    ) {}

    /** @throws PlanillaIlegible */
    public function execute(ReadPlanillaEnteData $data): InformeLectura
    {
        $documento = $this->lector->leer($data->rutaArchivo);
        $planilla = $this->selector->parserPara($documento)->leer($documento);

        return $this->informe->armar($planilla, $this->catalogo->get());
    }
}
