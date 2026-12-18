<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Ports;

final readonly class FotoProcesada
{
    public function __construct(
        public string $contenido,
        public string $mime,
        public int $ancho,
        public int $alto,
        public int $anchoOriginal,
        public int $altoOriginal,
    ) {}
}
