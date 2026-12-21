<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Data;

/** Un archivo que llegó en el request, ya leído (la capa Http no pasa el UploadedFile hacia adentro). */
final readonly class ArchivoSubido
{
    public function __construct(
        public string $contenido,
        public string $mime,
        public ?string $nombreOriginal,
    ) {}
}
