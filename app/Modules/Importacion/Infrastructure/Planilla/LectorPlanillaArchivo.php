<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Planilla;

use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Planilla\FormatoPlanilla;
use App\Modules\Importacion\Domain\Planilla\LectorPlanilla;
use App\Modules\Importacion\Domain\Planilla\PlanillaLeida;

/**
 * Detecta el formato por el contenido (no por la extensión: los `.xls` del sistema actual son HTML)
 * y abre la planilla con el lector que corresponde.
 */
final readonly class LectorPlanillaArchivo implements LectorPlanilla
{
    private const int BYTES_MUESTRA = 4096;

    public function __construct(
        private LectorOpenSpout $openSpout,
        private LectorTablaHtml $tablaHtml,
    ) {}

    public function abrir(string $ruta, ?string $hoja = null): PlanillaLeida
    {
        return match ($this->formato($ruta)) {
            FormatoPlanilla::Xlsx => $this->openSpout->abrirXlsx($ruta, $hoja),
            FormatoPlanilla::Csv => $this->openSpout->abrirCsv($ruta),
            FormatoPlanilla::TablaHtml => $this->tablaHtml->abrir($ruta),
        };
    }

    public function formato(string $ruta): FormatoPlanilla
    {
        if (! is_file($ruta) || ! is_readable($ruta)) {
            throw ImportacionException::archivoIlegible('no existe o no se puede abrir');
        }

        $muestra = (string) file_get_contents($ruta, false, null, 0, self::BYTES_MUESTRA);

        if ($muestra === '') {
            throw ImportacionException::archivoIlegible('está vacío');
        }

        if (str_starts_with($muestra, "PK\x03\x04")) {
            return FormatoPlanilla::Xlsx;
        }

        if (str_starts_with($muestra, "\xD0\xCF\x11\xE0")) {
            throw ImportacionException::formatoNoSoportado('es un Excel 97-2003 (.xls binario); guardarlo como .xlsx');
        }

        if (preg_match('/<\s*(table|tr|html)\b/i', $muestra) === 1) {
            return FormatoPlanilla::TablaHtml;
        }

        if (str_contains($muestra, "\0")) {
            throw ImportacionException::formatoNoSoportado('no es xlsx, csv ni una tabla HTML');
        }

        return FormatoPlanilla::Csv;
    }
}
