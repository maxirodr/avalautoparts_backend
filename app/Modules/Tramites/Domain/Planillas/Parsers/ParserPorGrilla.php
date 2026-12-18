<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Parsers;

use App\Modules\Tramites\Domain\Catalogo\DescripcionPieza;
use App\Modules\Tramites\Domain\Planillas\EncabezadoPlanilla;
use App\Modules\Tramites\Domain\Planillas\ParserPlanillaEnte;
use App\Modules\Tramites\Domain\Planillas\Pdf\DocumentoPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\PaginaPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\PalabraPdf;
use App\Modules\Tramites\Domain\Planillas\PlanillaLeida;
use App\Modules\Tramites\Domain\Planillas\TipoPlanillaEnte;

/**
 * Lo común a las planillas del ente: un título que las identifica, un encabezado y una tabla de
 * piezas a dos columnas (que puede seguir en varias hojas). Cada formato dice su título, las
 * palabras del encabezado de la tabla, de qué lado del número va la descripción y cómo se lee
 * su encabezado.
 */
abstract class ParserPorGrilla implements ParserPlanillaEnte
{
    abstract protected function tipo(): TipoPlanillaEnte;

    /** @return list<string> frases (normalizadas) que tienen que aparecer en el documento */
    abstract protected function frasesQueLaIdentifican(): array;

    /** @return list<string> palabras (normalizadas) del encabezado de la tabla: lo de arriba no es tabla */
    abstract protected function palabrasDelEncabezadoDeLaTabla(): array;

    abstract protected function descripcionAntesDelNumero(): bool;

    /** @param list<PalabraPdf> $arribaDeLaTabla palabras de la primera hoja por encima de la tabla */
    abstract protected function leerEncabezado(PaginaPdf $primeraHoja, array $arribaDeLaTabla): EncabezadoPlanilla;

    public function reconoce(DocumentoPdf $documento): bool
    {
        $texto = (new DescripcionPieza($documento->texto()))->normalizada();

        foreach ($this->frasesQueLaIdentifican() as $frase) {
            if (! str_contains($texto, $frase)) {
                return false;
            }
        }

        return true;
    }

    public function leer(DocumentoPdf $documento): PlanillaLeida
    {
        $grilla = new GrillaDosColumnas($this->descripcionAntesDelNumero());
        $renglones = [];
        $sinUbicar = [];

        foreach ($documento->paginas as $pagina) {
            $resultado = $grilla->leer($pagina, $this->finDelEncabezadoDeLaTabla($pagina));
            array_push($renglones, ...$resultado['renglones']);
            array_push($sinUbicar, ...$resultado['sinUbicar']);
        }

        $primeraHoja = $documento->paginas[0] ?? new PaginaPdf(1, 0.0, 0.0, []);
        $finDelEncabezado = $this->finDelEncabezadoDeLaTabla($primeraHoja) ?? PHP_FLOAT_MAX;
        $arriba = array_values(array_filter(
            $primeraHoja->palabras,
            static fn (PalabraPdf $palabra): bool => $palabra->centroY() <= $finDelEncabezado,
        ));

        return new PlanillaLeida(
            tipo: $this->tipo(),
            encabezado: $this->leerEncabezado($primeraHoja, $arriba),
            renglones: $renglones,
            textoSinUbicar: $sinUbicar,
            paginas: count($documento->paginas),
        );
    }

    /** Borde inferior del encabezado de la tabla en esta hoja (null si la hoja no lo repite). */
    private function finDelEncabezadoDeLaTabla(PaginaPdf $pagina): ?float
    {
        $fin = null;
        foreach ($pagina->palabras as $palabra) {
            if (in_array(EtiquetasDeEncabezado::normalizarEtiqueta($palabra->texto), $this->palabrasDelEncabezadoDeLaTabla(), true)) {
                $fin = max($fin ?? $palabra->yMax, $palabra->yMax);
            }
        }

        return $fin;
    }

    protected static function valorONull(?string $valor): ?string
    {
        $valor = $valor === null ? null : trim($valor);

        return $valor === '' ? null : $valor;
    }
}
