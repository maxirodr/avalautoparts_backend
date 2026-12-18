<?php

declare(strict_types=1);

use App\Shared\Obleas\FormatoObleaDesconocido;
use App\Shared\Obleas\Formatos\FormatoEtiqueta04d;
use App\Shared\Obleas\Formatos\FormatoHistorico;
use App\Shared\Obleas\Formatos\FormatoNuevo;
use App\Shared\Obleas\NumeroOblea;
use App\Shared\Obleas\ObleaNoEncontradaEnCodigo;

it('reconoce los tres formatos que conviven', function (string $leido, string $formato): void {
    expect(NumeroOblea::parse($leido)->formato()->clave())->toBe($formato);
})->with([
    'histórica: 8 dígitos' => ['09900007', FormatoHistorico::CLAVE],
    'etiqueta del 04D: 10 dígitos' => ['0009900007', FormatoEtiqueta04d::CLAVE],
    'nueva: 2 letras + 8 dígitos' => ['AB00000001', FormatoNuevo::CLAVE],
]);

it('iguala las cinco grafías del mismo número y no un número parecido', function (): void {
    $oblea = NumeroOblea::parse('AB00000007');

    foreach (['ab00000007', 'AB 0000 0007', 'AB-00000007', '(RUDAC AB00000007)', 'N° AB.00000007', "AB\u{200B}00000007", "AB\u{00A0}00000007"] as $grafia) {
        expect(NumeroOblea::parse($grafia)->esLaMismaQue($oblea))->toBeTrue($grafia)
            ->and(NumeroOblea::parse($grafia)->valor())->toBe('AB00000007');
    }

    expect(NumeroOblea::parse('AB00000070')->esLaMismaQue($oblea))->toBeFalse();
});

it('la oblea de 8, la de 10 y la de la factura sin ceros son la misma', function (): void {
    $historica = NumeroOblea::parse('09900007');
    $etiqueta = NumeroOblea::parse('0009900007');

    expect($historica->esLaMismaQue($etiqueta))->toBeTrue()
        ->and($historica->identidad())->toBe('9900007')
        ->and(NumeroOblea::identidadDeLectura('RUDAC 9900007'))->toBe($etiqueta->identidad())
        ->and(NumeroOblea::identidadDeLectura('9900070'))->not->toBe($etiqueta->identidad());
});

it('una oblea con letras no se iguala a una numérica con los mismos dígitos', function (): void {
    expect(NumeroOblea::parse('AB09900007')->esLaMismaQue(NumeroOblea::parse('0009900007')))->toBeFalse();
});

it('guarda la grafía leída y muestra la forma con sus ceros', function (): void {
    $oblea = NumeroOblea::parse(' (Rudac 0009900007) ');

    expect($oblea->leido())->toBe(' (Rudac 0009900007) ')
        ->and($oblea->valor())->toBe('0009900007')
        ->and($oblea->identidad())->toBe('9900007')
        ->and((string) $oblea)->toBe('0009900007');
});

it('rechaza lo que no es de ningún formato: la fila va a revisión, no se fuerza', function (string $leido): void {
    NumeroOblea::parse($leido);
})->throws(FormatoObleaDesconocido::class)->with([
    'la forma sin ceros de la factura no crea una oblea' => ['9900007'],
    'tres letras' => ['ABC00000001'],
    'nueve dígitos' => ['009900007'],
    'todo ceros' => ['00000000'],
    'vacío' => [''],
]);

it('extrae el número de la oblea nueva del contenido del QR y guarda el crudo', function (): void {
    $qr = 'https://ente.example/consulta?oblea=AB00000001&patente=ZZ999ZZ&color=GRIS&fecha=01012099';

    $oblea = NumeroOblea::desdeCodigoEscaneado($qr);

    expect($oblea->valor())->toBe('AB00000001')
        ->and($oblea->leido())->toBe('AB00000001')
        ->and($oblea->formato()->clave())->toBe(FormatoNuevo::CLAVE)
        ->and($oblea->codigoEscaneado())->toBe($qr);
});

it('lee el código de barras de la histórica', function (): void {
    expect(NumeroOblea::desdeCodigoEscaneado('09900007')->formato()->clave())->toBe(FormatoHistorico::CLAVE);
});

it('si el QR no trae un solo número de oblea, pide tipearlo', function (string $contenido): void {
    NumeroOblea::desdeCodigoEscaneado($contenido);
})->throws(ObleaNoEncontradaEnCodigo::class)->with([
    'sin número' => ['VEHICULO ZZ999ZZ COLOR GRIS'],
    'dos números nuevos distintos' => ['AB00000001 AB00000002'],
]);
