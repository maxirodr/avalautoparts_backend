<?php

declare(strict_types=1);

namespace App\Shared\Planillas;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/** Excel (.xlsx) con OpenSpout: escribe en streaming, apto para `php://output`. */
final class PlanillaXlsx implements Planilla
{
    public function escribir(string $destino, array $encabezados, iterable $filas): void
    {
        $writer = new Writer;
        $writer->openToFile($destino);
        $writer->addRow(Row::fromValuesWithStyle($encabezados, new Style(fontBold: true)));

        foreach ($filas as $fila) {
            $writer->addRow(Row::fromValues($fila));
        }

        $writer->close();
    }
}
