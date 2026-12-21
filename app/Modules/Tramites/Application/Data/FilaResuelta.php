<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Data;

/** Qué pieza del catálogo eligió la persona para un renglón de la planilla, y si se recuerda para las próximas. */
final readonly class FilaResuelta
{
    public function __construct(
        public int $fila,
        public string $piezaCatalogoUuid,
        public bool $recordar,
    ) {}
}
