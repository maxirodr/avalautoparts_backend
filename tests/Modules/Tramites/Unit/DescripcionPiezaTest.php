<?php

declare(strict_types=1);

use App\Modules\Tramites\Domain\Catalogo\DescripcionPieza;

it('normaliza mayúsculas, tildes, puntuación y espacios', function (): void {
    expect((new DescripcionPieza('  Módulo de  Inyección. '))->normalizada())->toBe('MODULO DE INYECCION');
});

it('separa la condición de entrega entre paréntesis', function (): void {
    $descripcion = new DescripcionPieza('Capot (sin la traba)');

    expect($descripcion->base())->toBe('CAPOT')
        ->and($descripcion->condicion())->toBe('SIN LA TRABA');
});

it('un paréntesis que el PDF dejó sin cerrar llega hasta el final', function (): void {
    $descripcion = new DescripcionPieza('PORTON TRASERO IZQUIERDO (SIN CERRADURA Y SIN TRAB');

    expect($descripcion->base())->toBe('PORTON TRASERO IZQUIERDO')
        ->and($descripcion->condicion())->toBe('SIN CERRADURA Y SIN TRAB');
});

it('las grafías del mismo nombre tienen la misma clave', function (string $a, string $b): void {
    expect((new DescripcionPieza($a))->clave())->toBe((new DescripcionPieza($b))->clave());
})->with([
    'abreviatura del lado' => ['LEVANTA CRISTALES ELÉCTRICO TRASERO IZQ.', 'LEVANTA CRISTALES ELECTRICO TRASERO IZQUIERDO'],
    'lado abreviado en femenino' => ['PUERTA TRASERA DER', 'PUERTA TRASERA DERECHA'],
    'junto o separado' => ['COMANDO DE LUCES Y LIMPIAPARABRISAS', 'COMANDO DE LUCES Y LIMPIA PARABRISAS'],
    'mayúsculas y tildes' => ['Óptica Derecha', 'OPTICA DERECHA'],
]);

it('una errata no se corrige sola', function (): void {
    expect((new DescripcionPieza('GUARDABARRO DELNATERO IZQ.'))->clave())
        ->not->toBe((new DescripcionPieza('GUARDABARRO DELANTERO IZQUIERDO'))->clave());
});
