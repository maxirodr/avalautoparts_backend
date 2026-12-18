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
    ) {}
}
