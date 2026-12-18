<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Planilla;

enum FormatoPlanilla: string
{
    case Xlsx = 'xlsx';
    case Csv = 'csv';
    /** Los `.xls` del sistema actual son una tabla HTML con otra extensión (modelo-datos §16.4). */
    case TablaHtml = 'tabla_html';
}
