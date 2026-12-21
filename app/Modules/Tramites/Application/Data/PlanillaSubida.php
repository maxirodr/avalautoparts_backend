<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Data;

/** El PDF del ente tal como llegó: `rutaTemporal` para leerlo y `contenido` para guardarlo. */
final readonly class PlanillaSubida
{
    public function __construct(
        public string $rutaTemporal,
        public string $contenido,
        public string $mime,
        public ?string $nombre,
    ) {}
}
