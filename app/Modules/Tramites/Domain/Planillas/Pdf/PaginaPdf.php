<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Pdf;

/** Una hoja del PDF con sus palabras. */
final readonly class PaginaPdf
{
    /** @param list<PalabraPdf> $palabras */
    public function __construct(
        public int $numero,
        public float $ancho,
        public float $alto,
        public array $palabras,
    ) {}

    /** Alto típico de un renglón (la mediana del alto de las palabras). */
    public function altoDeRenglon(): float
    {
        $altos = array_map(static fn (PalabraPdf $palabra): float => $palabra->alto(), $this->palabras);

        if ($altos === []) {
            return 0.0;
        }

        sort($altos);

        return $altos[intdiv(count($altos), 2)];
    }

    /**
     * Las palabras agrupadas en renglones (por la coordenada vertical), de arriba abajo
     * y cada renglón de izquierda a derecha.
     *
     * @param  list<PalabraPdf>|null  $palabras  un subconjunto de esta hoja (por defecto, todas)
     * @return list<list<PalabraPdf>>
     */
    public function renglones(?array $palabras = null): array
    {
        $palabras ??= $this->palabras;
        usort($palabras, static fn (PalabraPdf $a, PalabraPdf $b): int => $a->centroY() <=> $b->centroY());

        $tolerancia = max($this->altoDeRenglon() / 2, 1.0);
        $renglones = [];
        $actual = [];
        $centroActual = null;

        foreach ($palabras as $palabra) {
            if ($centroActual !== null && abs($palabra->centroY() - $centroActual) > $tolerancia) {
                $renglones[] = $actual;
                $actual = [];
            }

            $actual[] = $palabra;
            $centroActual = array_sum(array_map(static fn (PalabraPdf $p): float => $p->centroY(), $actual)) / count($actual);
        }

        if ($actual !== []) {
            $renglones[] = $actual;
        }

        return array_map(static function (array $renglon): array {
            usort($renglon, static fn (PalabraPdf $a, PalabraPdf $b): int => $a->xMin <=> $b->xMin);

            return $renglon;
        }, $renglones);
    }

    /** @param list<PalabraPdf> $palabras */
    public static function unir(array $palabras): string
    {
        return implode(' ', array_map(static fn (PalabraPdf $palabra): string => $palabra->texto, $palabras));
    }
}
