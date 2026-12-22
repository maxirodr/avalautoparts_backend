<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Un papel del caso listo para adjuntar. */
final readonly class ContenidoDelPapel
{
    public function __construct(
        public string $contenido,
        public string $mime,
        public string $nombre,
    ) {}
}
