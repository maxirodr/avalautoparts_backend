<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Excel;

use App\Modules\Tramites\Domain\Planillas\Listado\LectorDeListado;
use App\Modules\Tramites\Domain\Planillas\Listado\ListadoIlegible;
use DateTimeInterface;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\CSV\Options;
use OpenSpout\Reader\CSV\Reader as LectorCsv;
use OpenSpout\Reader\XLSX\Reader as LectorXlsx;

final class OpenSpoutLectorDeListado implements LectorDeListado
{
    private const int MAXIMO_FILAS = 5000;

    public function filas(string $ruta, string $extension): array
    {
        $lector = $extension === 'csv' ? new LectorCsv(new Options(FIELD_DELIMITER: $this->separador($ruta))) : new LectorXlsx;
        $filas = [];

        try {
            $lector->open($ruta);
            foreach ($lector->getSheetIterator() as $hoja) {
                foreach ($hoja->getRowIterator() as $fila) {
                    $filas[] = array_map(self::texto(...), array_values($fila->toArray()));

                    if (count($filas) > self::MAXIMO_FILAS) {
                        throw new ListadoIlegible('El listado es demasiado largo para ser el del día.');
                    }
                }
                break;
            }
            $lector->close();
        } catch (OpenSpoutException) {
            throw new ListadoIlegible('No se pudo abrir el listado: tiene que ser un Excel (.xlsx) o un CSV.');
        }

        return $filas;
    }

    private static function texto(mixed $celda): string
    {
        return match (true) {
            $celda instanceof DateTimeInterface => $celda->format('Y-m-d'),
            is_scalar($celda) => mb_scrub(trim((string) $celda)),
            default => '',
        };
    }

    /** Excel en castellano guarda los CSV con punto y coma. */
    private function separador(string $ruta): string
    {
        $primera = (string) strtok((string) file_get_contents($ruta, length: 4096), "\n");

        return substr_count($primera, ';') > substr_count($primera, ',') ? ';' : ',';
    }
}
