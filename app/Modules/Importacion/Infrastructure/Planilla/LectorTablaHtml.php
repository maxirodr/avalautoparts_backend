<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Planilla;

use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Planilla\FilaPlanilla;
use App\Modules\Importacion\Domain\Planilla\FormatoPlanilla;
use App\Modules\Importacion\Domain\Planilla\PlanillaLeida;
use Generator;

/**
 * Los `.xls` que exporta el sistema actual son una tabla HTML (un GridView: `<tr>` con `<th>`/`<td>` planos),
 * modelo-datos §16.4. Se lee la primera tabla: la primera fila son los encabezados.
 */
final class LectorTablaHtml
{
    private const string ENCODING_WINDOWS = 'Windows-1252';

    public function abrir(string $ruta): PlanillaLeida
    {
        $encabezados = [];

        foreach ($this->filasCrudas($ruta) as [$numero, $valores]) {
            $encabezados = Celdas::encabezados($valores);

            break;
        }

        $recorrido = function () use ($ruta, $encabezados): Generator {
            $primera = true;

            foreach ($this->filasCrudas($ruta) as [$numero, $valores]) {
                if ($primera) {
                    $primera = false;

                    continue;
                }

                yield new FilaPlanilla($numero, Celdas::porEncabezado($encabezados, $valores));
            }
        };

        return new PlanillaLeida(FormatoPlanilla::TablaHtml, [], null, $encabezados, $recorrido);
    }

    /** @return Generator<int, array{int, list<string>}> */
    private function filasCrudas(string $ruta): Generator
    {
        $html = file_get_contents($ruta);

        if ($html === false) {
            throw ImportacionException::archivoIlegible('no se puede abrir');
        }

        if (! mb_check_encoding($html, 'UTF-8')) {
            $html = (string) mb_convert_encoding($html, 'UTF-8', self::ENCODING_WINDOWS);
        }

        $tabla = preg_match('/<table\b.*?<\/table>/is', $html, $coincidencia) === 1 ? $coincidencia[0] : $html;
        $renglones = preg_split('/<tr\b[^>]*>/i', $tabla);

        $numero = 0;

        foreach (array_slice($renglones === false ? [] : $renglones, 1) as $renglon) {
            $numero++;
            preg_match_all('/<t[hd]\b[^>]*>(.*?)(?=<t[hd]\b|<\/tr>|$)/is', $renglon, $celdas);
            $valores = array_map(self::textoDeCelda(...), $celdas[1]);

            if (! Celdas::vacia($valores)) {
                yield [$numero, $valores];
            }
        }
    }

    private static function textoDeCelda(string $html): string
    {
        $sinEtiquetas = strip_tags((string) preg_replace('/<br\s*\/?>/i', "\n", $html));
        $texto = html_entity_decode($sinEtiquetas, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(str_replace("\u{00A0}", ' ', $texto));
    }
}
