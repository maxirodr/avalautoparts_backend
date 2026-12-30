<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Data;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;

/** El Excel que se sube desde la herramienta (H-SIS-15), ya guardado en un archivo temporal. */
final readonly class PlanillaSubida
{
    public function __construct(
        public TipoImportacion $tipo,
        public string $ruta,
        public string $nombreArchivo,
        public string $mime,
        public ?string $ubicacionUuid = null,
        /** AAAA-MM-DD: solo desde esa fecha (E1-IMP-03 crit. 2). */
        public ?string $desde = null,
        public ?string $hoja = null,
    ) {}
}
