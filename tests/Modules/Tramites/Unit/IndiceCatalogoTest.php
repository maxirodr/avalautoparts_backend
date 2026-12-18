<?php

declare(strict_types=1);

use App\Modules\Tramites\Domain\Catalogo\DescripcionPieza;
use App\Modules\Tramites\Domain\Catalogo\IndiceCatalogo;
use App\Modules\Tramites\Domain\Catalogo\PiezaDelIndice;
use App\Modules\Tramites\Domain\Catalogo\ResultadoCorrespondencia;

function indiceDePrueba(): IndiceCatalogo
{
    return new IndiceCatalogo([
        new PiezaDelIndice(1, 'CAPOT (SIN LA TRABA)', true),
        new PiezaDelIndice(2, 'RADIADOR DE AGUA', true, ['RADIADOR']),
        new PiezaDelIndice(3, 'RADIADOR DE ACEITE', true),
        new PiezaDelIndice(4, 'CAÑOS AIRE ACONDICIONADO', true),
        new PiezaDelIndice(5, 'GUARDABARRO DELANTERO IZQUIERDO', true),
        new PiezaDelIndice(6, 'PIEZA REPETIDA', true),
        new PiezaDelIndice(7, 'PIEZA REPETIDA (OTRA CONDICION)', true),
    ]);
}

it('encuentra la pieza por el nombre completo o sin la condición', function (string $comoLoEscribeElEnte, int $pieza): void {
    $correspondencia = indiceDePrueba()->buscar(new DescripcionPieza($comoLoEscribeElEnte));

    expect($correspondencia->resultado)->toBe(ResultadoCorrespondencia::Encontrada)
        ->and($correspondencia->pieza?->id)->toBe($pieza);
})->with([
    'igual' => ['CAPOT (SIN LA TRABA)', 1],
    'sin la condición' => ['CAPOT', 1],
    'por un alias' => ['Radiador', 2],
    'en dos renglones y con tildes' => ['Caños aire acondicionado', 4],
    'abreviado' => ['GUARDABARRO DELANTERO IZQ.', 5],
]);

it('si coincide con más de una pieza, elige una persona', function (): void {
    $correspondencia = indiceDePrueba()->buscar(new DescripcionPieza('PIEZA REPETIDA'));

    expect($correspondencia->resultado)->toBe(ResultadoCorrespondencia::Ambigua)
        ->and($correspondencia->pieza)->toBeNull()
        ->and($correspondencia->candidatas)->toHaveCount(2);
});

it('sin coincidencia difusa: una errata queda sin correspondencia', function (): void {
    expect(indiceDePrueba()->buscar(new DescripcionPieza('GUARDABARRO DELNATERO IZQ.'))->resultado)
        ->toBe(ResultadoCorrespondencia::SinCorrespondencia);
});

it('un carácter ilegible del PDF da una sugerencia que confirma una persona', function (): void {
    $correspondencia = indiceDePrueba()->buscar(new DescripcionPieza("CA\u{FFFD}OS AIRE ACONDICIONADO"));

    expect($correspondencia->resultado)->toBe(ResultadoCorrespondencia::CaracterIlegible)
        ->and($correspondencia->pieza)->toBeNull()
        ->and($correspondencia->candidatas[0]->id)->toBe(4);
});
