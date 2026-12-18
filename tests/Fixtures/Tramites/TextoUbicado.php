<?php

declare(strict_types=1);

namespace Tests\Fixtures\Tramites;

/** Un texto puesto en una hoja: `y` es el borde superior (crece hacia abajo, como pdftotext -bbox). */
final readonly class TextoUbicado
{
    public function __construct(
        public int $pagina,
        public float $x,
        public float $y,
        public string $texto,
        public float $tamanio,
    ) {}
}
