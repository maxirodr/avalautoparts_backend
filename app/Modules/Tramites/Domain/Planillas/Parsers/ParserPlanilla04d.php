<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Parsers;

use App\Modules\Tramites\Domain\Planillas\EncabezadoPlanilla;
use App\Modules\Tramites\Domain\Planillas\Pdf\PaginaPdf;
use App\Modules\Tramites\Domain\Planillas\TipoPlanillaEnte;

/**
 * Baja física: "Planilla de individualización de autopartes autorizadas". Encabezado con el
 * certificado de baja, el control del formulario 04D y el dominio (los valores debajo de sus
 * etiquetas); tabla a dos columnas que se lee descripción → número (10 dígitos).
 */
final class ParserPlanilla04d extends ParserPorGrilla
{
    protected function tipo(): TipoPlanillaEnte
    {
        return TipoPlanillaEnte::Baja04d;
    }

    /** El ente imprime el título con una errata ("INDIVIDUALIZACOIN"): se reconoce por el resto. */
    protected function frasesQueLaIdentifican(): array
    {
        return ['PLANILLA DE INDIVIDUALIZ', 'AUTOPARTES AUTORIZADAS', 'CERTIFICADO DE BAJA'];
    }

    protected function palabrasDelEncabezadoDeLaTabla(): array
    {
        return ['ETIQUETA', 'PIEZA'];
    }

    protected function descripcionAntesDelNumero(): bool
    {
        return true;
    }

    protected function leerEncabezado(PaginaPdf $primeraHoja, array $arribaDeLaTabla): EncabezadoPlanilla
    {
        $renglones = $primeraHoja->renglones($arribaDeLaTabla);
        $pares = [];

        foreach ($renglones as $i => $renglon) {
            $texto = EtiquetasDeEncabezado::normalizarEtiqueta(PaginaPdf::unir($renglon));
            if (str_contains($texto, 'CERTIFICADO') && isset($renglones[$i + 1])) {
                $pares = EtiquetasDeEncabezado::debajo($renglon, $renglones[$i + 1]);
                break;
            }
        }

        return new EncabezadoPlanilla(
            dominio: self::valorONull(self::buscar($pares, 'DOMINIO')),
            certificadoBaja: self::valorONull(self::buscar($pares, 'CERTIFICADO')),
            controlFormulario04d: self::valorONull(self::buscar($pares, 'CONTROL')),
        );
    }

    /** @param array<string, string> $pares */
    private static function buscar(array $pares, string $palabra): ?string
    {
        foreach ($pares as $etiqueta => $valor) {
            if (str_contains($etiqueta, $palabra)) {
                return $valor;
            }
        }

        return null;
    }
}
