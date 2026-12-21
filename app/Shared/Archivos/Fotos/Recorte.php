<?php

declare(strict_types=1);

namespace App\Shared\Archivos\Fotos;

/** El encuadre que eligió la persona, en píxeles de la foto original ya derecha. */
final readonly class Recorte
{
    public function __construct(
        public int $x,
        public int $y,
        public int $ancho,
        public int $alto,
    ) {}

    public function entraEn(int $ancho, int $alto): bool
    {
        return $this->x >= 0 && $this->y >= 0 && $this->ancho > 0 && $this->alto > 0
            && $this->x + $this->ancho <= $ancho && $this->y + $this->alto <= $alto;
    }
}
