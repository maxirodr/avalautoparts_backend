<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Pdf;

/** El texto de un PDF con coordenadas, hoja por hoja (lo que entrega el LectorPdf). */
final readonly class DocumentoPdf
{
    /** @param list<PaginaPdf> $paginas */
    public function __construct(public array $paginas) {}

    public function cantidadDePalabras(): int
    {
        return array_sum(array_map(static fn (PaginaPdf $pagina): int => count($pagina->palabras), $this->paginas));
    }

    /** Todo el texto, renglón por renglón, para reconocer el formato por su título. */
    public function texto(): string
    {
        $renglones = [];
        foreach ($this->paginas as $pagina) {
            foreach ($pagina->renglones() as $renglon) {
                $renglones[] = PaginaPdf::unir($renglon);
            }
        }

        return implode("\n", $renglones);
    }
}
