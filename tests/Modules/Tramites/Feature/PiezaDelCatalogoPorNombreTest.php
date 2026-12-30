<?php

declare(strict_types=1);

use App\Modules\Tramites\Contracts\PiezaDelCatalogoPorNombre;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogoAlias;

beforeEach(function (): void {
    $this->pieza = fn (string $descripcion, array $datos = []): PiezaCatalogo => PiezaCatalogo::factory()->create(['descripcion' => $descripcion, ...$datos]);
    $this->buscar = fn (string $nombre): ?int => app(PiezaDelCatalogoPorNombre::class)->porNombre($nombre)?->id;
});

it('encuentra la pieza por su descripción sin tildes, mayúsculas ni espacios de más', function (): void {
    $alternador = ($this->pieza)('ALTERNADOR', ['codigo_oficial' => '9101']);

    $data = app(PiezaDelCatalogoPorNombre::class)->porNombre('  Alternador ');

    expect($data?->id)->toBe($alternador->id)
        ->and($data?->uuid)->toBe($alternador->uuid)
        ->and($data?->codigoOficial)->toBe('9101')
        ->and($data?->descripcion)->toBe('ALTERNADOR')
        ->and(($this->buscar)('ALTERNADÓR'))->toBe($alternador->id);
});

it('encuentra la pieza por un alias del catálogo', function (): void {
    $optica = ($this->pieza)('FARO DELANTERO IZQUIERDO');
    PiezaCatalogoAlias::query()->create(['pieza_catalogo_id' => $optica->id, 'alias' => 'OPTICA DEL IZQ']);

    expect(($this->buscar)('Óptica del izq.'))->toBe($optica->id);
});

it('el nombre sin la condición entre paréntesis encuentra la pieza que la tiene', function (): void {
    $capot = ($this->pieza)('CAPOT (SIN LA TRABA)');
    $caja = ($this->pieza)('CAJA DE TRANSFERENCIA (4X4)');

    expect(($this->buscar)('Capot'))->toBe($capot->id)
        ->and(($this->buscar)('Caja de Transferencia'))->toBe($caja->id);
});

it('el nombre con la condición escrita igual que el catálogo coincide completo', function (): void {
    $eje = ($this->pieza)('EJE TRASERO (SIN PUNTA Y SIN SISTEMA DE FRENO)');

    expect(($this->buscar)('EJE TRASERO (SIN PUNTA Y SIN SISTEMA DE FRENO)'))->toBe($eje->id);
});

it('la clase al final del nombre, con guion o guion largo, no impide encontrarla', function (): void {
    $amortiguador = ($this->pieza)('AMORTIGUADOR TAPA BAUL IZQUIERDO');
    $paragolpe = ($this->pieza)('PARAGOLPE TRASERO (COMPLETO)');

    expect(($this->buscar)('AMORTIGUADOR TAPA BAÚL IZQUIERDO – APC'))->toBe($amortiguador->id)
        ->and(($this->buscar)('Amortiguador tapa baúl izquierdo - APC'))->toBe($amortiguador->id)
        ->and(($this->buscar)('Paragolpe trasero – C'))->toBe($paragolpe->id)
        ->and(($this->buscar)('Paragolpe trasero - c'))->toBe($paragolpe->id);
});

it('si hay más de una pieza que coincide no elige ninguna', function (): void {
    ($this->pieza)('PUERTA (DELANTERA)');
    ($this->pieza)('PUERTA (TRASERA)');

    expect(($this->buscar)('Puerta'))->toBeNull();
});

it('si no hay ninguna da null: sin coincidencia difusa', function (): void {
    ($this->pieza)('ALTERNADOR');

    expect(($this->buscar)('Alternadro'))->toBeNull()
        ->and(($this->buscar)(''))->toBeNull()
        ->and(($this->buscar)('– APC'))->toBeNull();
});

it('también encuentra las piezas que Aval hoy no pide', function (): void {
    $inactiva = ($this->pieza)('BURRO DE ARRANQUE', ['activo' => false]);

    expect(($this->buscar)('Burro de arranque'))->toBe($inactiva->id);
});
