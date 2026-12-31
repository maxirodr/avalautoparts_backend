<?php

declare(strict_types=1);

use App\Modules\Importacion\Domain\Esquemas\MapeoColumnas;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Esquemas\PlanillaBuscadorEsquema;

/** @return list<string> */
function motivosDelBuscador(array $valores): array
{
    return array_map(static fn (Motivo $m): string => $m->codigo, (new PlanillaBuscadorEsquema)->validar($valores)->motivos);
}

it('figurar en la planilla sin aclarar nada es que la pieza está', function (): void {
    $resultado = (new PlanillaBuscadorEsquema)->validar(['rp' => '95.001', 'pieza' => '  Capot  ficticio ']);

    expect($resultado->esValida())->toBeTrue()
        ->and($resultado->normalizados)->toMatchArray(['rp' => 95001, 'pieza' => 'Capot ficticio', 'esta' => true, 'cantidad' => null, 'conservacion' => null]);
});

it('lee que la pieza no está de las formas en que se escribe en una planilla', function (string $celda): void {
    expect((new PlanillaBuscadorEsquema)->validar(['rp' => '95001', 'pieza' => 'Capot', 'esta' => $celda, 'conservacion' => 'Bueno'])->normalizados)
        ->toMatchArray(['esta' => false, 'cantidad' => null, 'conservacion' => null]);
})->with(['No', 'NO ESTÁ', 'falta', 'n', '0']);

it('una cantidad en cero es que no está, y con cantidad están esas y no todas', function (): void {
    $esquema = new PlanillaBuscadorEsquema;

    expect($esquema->validar(['rp' => '95001', 'pieza' => 'Cubierta', 'cantidad' => '0'])->normalizados)->toMatchArray(['esta' => false, 'cantidad' => null])
        ->and($esquema->validar(['rp' => '95001', 'pieza' => 'Cubierta', 'esta' => 'Sí', 'cantidad' => '2'])->normalizados)->toMatchArray(['esta' => true, 'cantidad' => 2]);
});

it('lleva el estado de la pieza a la escala del sistema, también si viene en la columna de si está', function (): void {
    $esquema = new PlanillaBuscadorEsquema;

    expect($esquema->validar(['rp' => '95001', 'pieza' => 'Capot', 'conservacion' => 'Muy Bueno'])->normalizados['conservacion'])->toBe('muy_bueno')
        ->and($esquema->validar(['rp' => '95001', 'pieza' => 'Capot', 'esta' => 'Regular'])->normalizados)->toMatchArray(['esta' => true, 'conservacion' => 'regular']);
});

it('un renglón sin RP, sin pieza o con un dato que no se entiende no se carga', function (): void {
    expect(motivosDelBuscador(['rp' => '', 'pieza' => 'Capot']))->toBe(['falta_rp'])
        ->and(motivosDelBuscador(['rp' => '95001', 'pieza' => '']))->toBe(['falta_pieza'])
        ->and(motivosDelBuscador(['rp' => '95001', 'pieza' => 'Capot', 'esta' => 'quizás']))->toBe(['invalido_esta'])
        ->and(motivosDelBuscador(['rp' => '95001', 'pieza' => 'Capot', 'conservacion' => 'impecable']))->toBe(['invalido_conservacion'])
        ->and(motivosDelBuscador(['rp' => '95001', 'pieza' => 'Capot', 'cantidad' => 'dos']))->toBe(['invalido_cantidad'])
        ->and(motivosDelBuscador(['rp' => '95001', 'pieza' => 'Capot', 'esta' => 'No', 'cantidad' => '2']))->toBe(['invalido_cantidad']);
});

it('la misma pieza del mismo vehículo es la misma clave aunque cambien las mayúsculas y las tildes', function (): void {
    $esquema = new PlanillaBuscadorEsquema;
    $clave = fn (string $rp, string $pieza): array => $esquema->clavesDuplicado($esquema->validar(['rp' => $rp, 'pieza' => $pieza])->normalizados);

    expect($clave('95001', 'Paragolpes  Trasero'))->toBe($clave('95001', 'PARAGOLPES TRASERO'))
        ->and($clave('95001', 'Capot'))->not->toBe($clave('95002', 'Capot'))
        ->and($clave('', 'Capot'))->toBe([]);
});

it('reconoce los encabezados con los que se suele escribir cada columna', function (): void {
    $mapeo = MapeoColumnas::resolver(new PlanillaBuscadorEsquema, ['Nro Interno', 'Repuesto', 'Está', 'Cant', 'Estado de conservación', 'Observaciones', 'Patente']);

    expect($mapeo)->toBeInstanceOf(MapeoColumnas::class);
});
