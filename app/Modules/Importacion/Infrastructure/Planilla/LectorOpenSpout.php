<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Planilla;

use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Planilla\FilaPlanilla;
use App\Modules\Importacion\Domain\Planilla\FormatoPlanilla;
use App\Modules\Importacion\Domain\Planilla\PlanillaLeida;
use Generator;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\CSV\Sheet as CsvSheet;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Reader\XLSX\Sheet as XlsxSheet;

/** xlsx y csv por streaming (openspout): no carga el archivo entero en memoria. */
final class LectorOpenSpout
{
    private const int BYTES_MUESTRA_CSV = 65536;

    private const string ENCODING_WINDOWS = 'Windows-1252';

    public function abrirXlsx(string $ruta, ?string $hoja): PlanillaLeida
    {
        $hojas = [];
        $this->conLector(
            fn (): XlsxReader => new XlsxReader(new XlsxOptions(SHOULD_PRESERVE_EMPTY_ROWS: true)),
            $ruta,
            function (XlsxReader|CsvReader $lector) use (&$hojas): void {
                foreach ($lector->getSheetIterator() as $sheet) {
                    $hojas[] = $sheet->getName();
                }
            },
        );

        if ($hoja !== null && ! in_array($hoja, $hojas, true)) {
            throw ImportacionException::hojaInexistente($hoja);
        }

        $elegida = $hoja ?? ($hojas[0] ?? null);
        $crear = fn (): XlsxReader => new XlsxReader(new XlsxOptions(SHOULD_PRESERVE_EMPTY_ROWS: true));

        return $this->planilla(FormatoPlanilla::Xlsx, $hojas, $elegida, $ruta, $crear);
    }

    public function abrirCsv(string $ruta): PlanillaLeida
    {
        $muestra = (string) file_get_contents($ruta, false, null, 0, self::BYTES_MUESTRA_CSV);
        $sinBom = str_starts_with($muestra, "\xEF\xBB\xBF") ? substr($muestra, 3) : $muestra;
        $encoding = mb_check_encoding($sinBom, 'UTF-8') ? 'UTF-8' : self::ENCODING_WINDOWS;
        $delimitador = $this->delimitador(strtok($sinBom, "\n") ?: '');

        $crear = fn (): CsvReader => new CsvReader(new CsvOptions(
            SHOULD_PRESERVE_EMPTY_ROWS: true,
            FIELD_DELIMITER: $delimitador,
            ENCODING: $encoding,
        ));

        return $this->planilla(FormatoPlanilla::Csv, [], null, $ruta, $crear);
    }

    /**
     * @param  list<string>  $hojas
     * @param  \Closure(): (XlsxReader|CsvReader)  $crear
     */
    private function planilla(FormatoPlanilla $formato, array $hojas, ?string $hoja, string $ruta, \Closure $crear): PlanillaLeida
    {
        $encabezados = Celdas::encabezados($this->primeraFila($crear, $ruta, $hoja));

        $recorrido = function () use ($crear, $ruta, $hoja, $encabezados): Generator {
            $primera = true;

            foreach ($this->filasCrudas($crear, $ruta, $hoja) as [$numero, $valores]) {
                if ($primera) {
                    $primera = false;

                    continue;
                }

                yield new FilaPlanilla($numero, Celdas::porEncabezado($encabezados, $valores));
            }
        };

        return new PlanillaLeida($formato, $hojas, $hoja, $encabezados, $recorrido);
    }

    /**
     * @param  \Closure(): (XlsxReader|CsvReader)  $crear
     * @return list<string>
     */
    private function primeraFila(\Closure $crear, string $ruta, ?string $hoja): array
    {
        $primera = [];

        foreach ($this->filasCrudas($crear, $ruta, $hoja) as [, $valores]) {
            $primera = $valores;

            break;
        }

        // Al cortar la lectura antes del final, openspout deja el XMLReader de la hoja en un ciclo de
        // referencias: en Windows el archivo queda bloqueado hasta que corre el GC.
        gc_collect_cycles();

        return $primera;
    }

    /**
     * Filas no vacías con su número real en la hoja (cuenta también las vacías que se saltean).
     *
     * @param  \Closure(): (XlsxReader|CsvReader)  $crear
     * @return Generator<int, array{int, list<string>}>
     */
    private function filasCrudas(\Closure $crear, string $ruta, ?string $hoja): Generator
    {
        $lector = $crear();
        $this->abrirLector($lector, $ruta);

        try {
            $sheet = $this->hoja($lector, $hoja);

            if ($sheet === null) {
                return;
            }

            $numero = 0;

            /** @var Row $row */
            foreach ($sheet->getRowIterator() as $row) {
                $numero++;
                $valores = array_map(Celdas::texto(...), array_values($row->toArray()));

                if (! Celdas::vacia($valores)) {
                    yield [$numero, $valores];
                }
            }
        } finally {
            $lector->close();
        }
    }

    private function hoja(XlsxReader|CsvReader $lector, ?string $hoja): XlsxSheet|CsvSheet|null
    {
        foreach ($lector->getSheetIterator() as $sheet) {
            if ($hoja === null || $sheet->getName() === $hoja) {
                return $sheet;
            }
        }

        return null;
    }

    /**
     * @param  \Closure(): (XlsxReader|CsvReader)  $crear
     * @param  \Closure(XlsxReader|CsvReader): void  $usar
     */
    private function conLector(\Closure $crear, string $ruta, \Closure $usar): void
    {
        $lector = $crear();
        $this->abrirLector($lector, $ruta);

        try {
            $usar($lector);
        } finally {
            $lector->close();
        }
    }

    private function abrirLector(XlsxReader|CsvReader $lector, string $ruta): void
    {
        try {
            $lector->open($ruta);
        } catch (IOException $e) {
            throw ImportacionException::archivoIlegible($e->getMessage());
        }
    }

    private function delimitador(string $primeraLinea): string
    {
        $conteos = [';' => substr_count($primeraLinea, ';'), ',' => substr_count($primeraLinea, ','), "\t" => substr_count($primeraLinea, "\t")];
        arsort($conteos);

        return (string) array_key_first($conteos);
    }
}
