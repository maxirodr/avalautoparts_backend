<?php

declare(strict_types=1);

use App\Modules\Tramites\Infrastructure\Pdf\PopplerLectorPdf;

it('convierte la salida de pdftotext -bbox en hojas con palabras y sus cajas', function (): void {
    $xhtml = <<<'XHTML'
        <!DOCTYPE html><html><body><doc>
          <page width="595.000000" height="842.000000">
            <word xMin="40.000000" yMin="127.500000" xMax="80.250000" yMax="136.500000">CA&#209;OS</word>
            <word xMin="139.000000" yMin="127.500000" xMax="184.000000" yMax="136.500000">0099000101</word>
          </page>
          <page width="595.000000" height="842.000000">
            <word xMin="40.000000" yMin="43.000000" xMax="70.000000" yMax="52.000000">A&amp;B</word>
          </page>
        </doc></body></html>
        XHTML;

    $documento = PopplerLectorPdf::parsearBbox($xhtml);

    expect($documento->paginas)->toHaveCount(2)
        ->and($documento->paginas[0]->ancho)->toBe(595.0)
        ->and($documento->paginas[0]->palabras[0]->texto)->toBe('CAÑOS')
        ->and($documento->paginas[0]->palabras[1]->xMin)->toBe(139.0)
        ->and($documento->paginas[1]->numero)->toBe(2)
        ->and($documento->paginas[1]->palabras[0]->texto)->toBe('A&B')
        ->and($documento->cantidadDePalabras())->toBe(3);
});
