<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Pdf;

/** Una palabra del PDF con su caja (puntos; el eje y crece hacia abajo, como lo da pdftotext -bbox). */
final readonly class PalabraPdf
{
    public function __construct(
        public string $texto,
        public float $xMin,
        public float $yMin,
        public float $xMax,
        public float $yMax,
    ) {}

    public function centroX(): float
    {
        return ($this->xMin + $this->xMax) / 2;
    }

    public function centroY(): float
    {
        return ($this->yMin + $this->yMax) / 2;
    }

    public function alto(): float
    {
        return $this->yMax - $this->yMin;
    }
}
