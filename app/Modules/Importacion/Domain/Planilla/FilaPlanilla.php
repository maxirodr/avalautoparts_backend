<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Planilla;

/** Un renglón de la planilla: su número (como lo ve quien abre el archivo) y sus celdas por encabezado. */
final readonly class FilaPlanilla
{
    /**
     * @param  array<string, string>  $celdas  encabezado original → valor como texto
     */
    public function __construct(
        public int $numero,
        public array $celdas,
    ) {}
}
