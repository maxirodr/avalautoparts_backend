<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Data;

/** Una foto que llegó en el request, ya leída: la capa Http no pasa el archivo subido hacia adentro (ADR-003). */
final readonly class FotoSubida
{
    public function __construct(
        public string $contenido,
        public string $mime,
    ) {}
}
