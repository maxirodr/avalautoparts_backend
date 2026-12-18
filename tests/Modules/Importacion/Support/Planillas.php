<?php

declare(strict_types=1);

namespace Tests\Modules\Importacion\Support;

use App\Modules\Importacion\Domain\Rules\Cuit;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Planillas de prueba con datos inventados que se ven inventados (CUIT 30-0000000N-D, "Aseguradora Ficticia N").
 * 🔴 Nunca datos reales del cliente.
 */
final class Planillas
{
    /** @var list<string> */
    private static array $creados = [];

    /** CUIT ficticio con dígito verificador válido. */
    public static function cuit(int $n): string
    {
        for ($i = $n; ; $i++) {
            $base = '30'.sprintf('%08d', $i);
            $dv = Cuit::digitoVerificador($base);

            if ($dv >= 0) {
                return $base.$dv;
            }
        }
    }

    /** @param  list<list<string|int|float|null>>  $filas  la primera es la de encabezados */
    public static function csv(array $filas, string $separador = ';', bool $windows1252 = false): string
    {
        $ruta = self::ruta('csv');
        $archivo = fopen($ruta, 'wb');
        assert($archivo !== false);

        foreach ($filas as $fila) {
            fputcsv($archivo, array_map(static fn ($v): string => (string) $v, $fila), $separador, '"', '');
        }

        fclose($archivo);

        if ($windows1252) {
            file_put_contents($ruta, mb_convert_encoding((string) file_get_contents($ruta), 'Windows-1252', 'UTF-8'));
        }

        return $ruta;
    }

    /**
     * @param  array<string, list<list<string|int|float|null>>>  $hojas  nombre → filas (null = fila vacía)
     */
    public static function xlsx(array $hojas): string
    {
        $ruta = self::ruta('xlsx');
        $writer = new XlsxWriter;
        $writer->openToFile($ruta);
        $primera = true;

        foreach ($hojas as $nombre => $filas) {
            $sheet = $primera ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName($nombre);
            $primera = false;

            foreach ($filas as $fila) {
                $writer->addRow(Row::fromValues($fila));
            }
        }

        $writer->close();

        return $ruta;
    }

    /** Como los `.xls` del sistema actual: una tabla HTML con extensión .xls. @param  list<list<string>>  $filas */
    public static function xlsHtml(array $filas): string
    {
        $html = "<div>\r\n<table cellspacing=\"0\" rules=\"all\" border=\"1\">\r\n";

        foreach ($filas as $i => $fila) {
            $etiqueta = $i === 0 ? 'th scope="col"' : 'td';
            $cierre = $i === 0 ? 'th' : 'td';
            $html .= "\t<tr>\r\n\t\t".implode('', array_map(
                static fn (string $v): string => "<{$etiqueta}>".htmlspecialchars($v)."</{$cierre}>",
                $fila,
            ))."\r\n\t</tr>";
        }

        $ruta = self::ruta('xls');
        file_put_contents($ruta, $html."\r\n</table>\r\n</div>");

        return $ruta;
    }

    public static function binario(string $contenido): string
    {
        $ruta = self::ruta('xls');
        file_put_contents($ruta, $contenido);

        return $ruta;
    }

    public static function ruta(string $extension): string
    {
        $ruta = sys_get_temp_dir().DIRECTORY_SEPARATOR.'importacion_test_'.bin2hex(random_bytes(6)).'.'.$extension;
        self::$creados[] = $ruta;

        return $ruta;
    }

    public static function limpiar(): void
    {
        $creados = self::$creados;
        self::$creados = [];

        foreach ($creados as $ruta) {
            if (is_file($ruta)) {
                unlink($ruta);
            }
        }
    }

    /** @return list<list<string>> */
    public static function companias(int $cantidad, int $desde = 1): array
    {
        $filas = [['Razón Social', 'Cuit', 'Mail', 'Dirección', 'Teléfono', 'Id']];

        for ($i = $desde; $i < $desde + $cantidad; $i++) {
            $filas[] = ["Aseguradora Ficticia {$i}", self::cuit($i), "tramites{$i}@ficticia.test", "Calle Falsa {$i}", '0000-0000', "E{$i}"];
        }

        return $filas;
    }
}
