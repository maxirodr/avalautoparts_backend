<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Parsers;

use App\Modules\Tramites\Domain\Catalogo\DescripcionPieza;
use App\Modules\Tramites\Domain\Planillas\Pdf\PaginaPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\PalabraPdf;

/**
 * Lee pares "ETIQUETA: valor" de un encabezado. Las etiquetas se devuelven normalizadas
 * (mayúsculas, sin tildes ni signos: `N° MOTOR:` → `N MOTOR`).
 */
final class EtiquetasDeEncabezado
{
    /**
     * Etiqueta y valor en el mismo renglón ("DOMINIO: ZZ999ZZ", "MARCA MOTOR:   MARCA").
     * Un hueco grande entre palabras separa un par del siguiente.
     *
     * @param  list<list<PalabraPdf>>  $renglones
     * @return array<string, string>
     */
    public static function enLinea(array $renglones, float $altoDeRenglon): array
    {
        $pares = [];

        foreach ($renglones as $renglon) {
            $segmentos = self::segmentos($renglon, $altoDeRenglon * 1.2);
            $etiquetaPendiente = null;

            foreach ($segmentos as $segmento) {
                $texto = PaginaPdf::unir($segmento);
                $dosPuntos = mb_strpos($texto, ':');

                if ($dosPuntos === false) {
                    if ($etiquetaPendiente !== null) {
                        $pares[$etiquetaPendiente] ??= $texto;
                        $etiquetaPendiente = null;
                    }

                    continue;
                }

                $etiqueta = self::normalizarEtiqueta(mb_substr($texto, 0, $dosPuntos));
                $valor = trim(mb_substr($texto, $dosPuntos + 1));

                if ($valor === '') {
                    $etiquetaPendiente = $etiqueta;
                } else {
                    $pares[$etiqueta] ??= $valor;
                    $etiquetaPendiente = null;
                }
            }
        }

        return $pares;
    }

    /**
     * Etiquetas en un renglón y sus valores en el renglón de abajo (encabezado del 04D):
     * cada valor va con la etiqueta que tiene encima.
     *
     * @param  list<PalabraPdf>  $etiquetas
     * @param  list<PalabraPdf>  $valores
     * @return array<string, string>
     */
    public static function debajo(array $etiquetas, array $valores): array
    {
        $grupos = [];
        $actual = [];
        foreach ($etiquetas as $palabra) {
            $actual[] = $palabra;
            if (str_ends_with($palabra->texto, ':')) {
                $grupos[] = $actual;
                $actual = [];
            }
        }

        $pares = [];
        foreach ($valores as $valor) {
            $mejor = null;
            $menor = PHP_FLOAT_MAX;
            foreach ($grupos as $i => $grupo) {
                $centro = ($grupo[0]->xMin + end($grupo)->xMax) / 2;
                if (abs($centro - $valor->centroX()) < $menor) {
                    $menor = abs($centro - $valor->centroX());
                    $mejor = $i;
                }
            }

            if ($mejor !== null) {
                $etiqueta = self::normalizarEtiqueta(rtrim(PaginaPdf::unir($grupos[$mejor]), ':'));
                $pares[$etiqueta] = isset($pares[$etiqueta]) ? $pares[$etiqueta].' '.$valor->texto : $valor->texto;
            }
        }

        return $pares;
    }

    public static function normalizarEtiqueta(string $etiqueta): string
    {
        $normalizada = (string) preg_replace('/[^A-Z0-9 ]+/u', ' ', (new DescripcionPieza($etiqueta))->normalizada());

        return trim((string) preg_replace('/\s+/', ' ', $normalizada));
    }

    /**
     * @param  list<PalabraPdf>  $renglon
     * @return list<list<PalabraPdf>>
     */
    private static function segmentos(array $renglon, float $hueco): array
    {
        $segmentos = [];
        $actual = [];
        foreach ($renglon as $palabra) {
            if ($actual !== [] && $palabra->xMin - end($actual)->xMax > $hueco) {
                $segmentos[] = $actual;
                $actual = [];
            }
            $actual[] = $palabra;
        }
        if ($actual !== []) {
            $segmentos[] = $actual;
        }

        return $segmentos;
    }
}
