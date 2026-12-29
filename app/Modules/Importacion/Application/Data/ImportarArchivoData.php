<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Data;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;

final readonly class ImportarArchivoData
{
    public function __construct(
        public TipoImportacion $tipo,
        public string $ruta,
        public string $nombreArchivo,
        public ?string $hoja = null,
        public ?int $ubicacionId = null,
        /** Y-m-d: las filas con fecha anterior quedan omitidas (E1-IMP-03 crit. 2). */
        public ?string $desde = null,
    ) {}
}
