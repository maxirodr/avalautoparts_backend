<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Informe;

use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Ports\EscritorInformeRechazos;

/**
 * CSV para abrir en Excel (UTF-8 con BOM, separador ";"). Cada celda que empieza con = + - @ se
 * escapa con un apóstrofo: CSV injection (seguridad.md A03).
 */
final class InformeRechazosCsv implements EscritorInformeRechazos
{
    private const string SEPARADOR = ';';

    public function escribir(string $ruta, array $encabezados, iterable $rechazos): int
    {
        $archivo = @fopen($ruta, 'wb');

        if ($archivo === false) {
            throw ImportacionException::archivoIlegible('no se puede escribir el informe en esa ruta');
        }

        $filas = 0;

        try {
            fwrite($archivo, "\xEF\xBB\xBF");
            $this->linea($archivo, ['Fila', 'Motivo', 'Detalle', ...$encabezados]);

            foreach ($rechazos as $rechazo) {
                $celdas = array_map(static fn (string $e): string => $rechazo['celdas'][$e] ?? '', $encabezados);
                $this->linea($archivo, [
                    (string) $rechazo['numero'],
                    implode(' | ', array_map(static fn (Motivo $m): string => $m->codigo, $rechazo['motivos'])),
                    implode(' | ', array_map(static fn (Motivo $m): string => $m->detalle, $rechazo['motivos'])),
                    ...$celdas,
                ]);
                $filas++;
            }
        } finally {
            fclose($archivo);
        }

        return $filas;
    }

    /**
     * @param  resource  $archivo
     * @param  list<string>  $valores
     */
    private function linea($archivo, array $valores): void
    {
        fputcsv($archivo, array_map(self::escapar(...), $valores), self::SEPARADOR, '"', '');
    }

    public static function escapar(string $valor): string
    {
        return preg_match('/^[=+\-@\t\r]/', $valor) === 1 ? "'".$valor : $valor;
    }
}
