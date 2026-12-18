<?php

declare(strict_types=1);

use App\Modules\Importacion\Domain\Models\Importacion;
use Tests\Modules\Importacion\Support\FakeRegistros;
use Tests\Modules\Importacion\Support\Planillas;

afterEach(fn () => Planillas::limpiar());

it('importacion:ensayar muestra conteos y motivos pero nunca el contenido de las celdas', function (): void {
    $filas = Planillas::companias(2);
    $filas[] = ['Aseguradora Ficticia Secreta', '30-1', '', '', '', 'E9'];

    $this->artisan('importacion:ensayar', ['tipo' => 'cero4d_companias', 'archivo' => Planillas::csv($filas)])
        ->expectsOutputToContain('no se escribió nada en la base')
        ->expectsOutputToContain('invalido_cuit')
        ->doesntExpectOutputToContain('Aseguradora Ficticia Secreta')
        ->assertSuccessful();

    expect(Importacion::query()->count())->toBe(0);
});

it('importacion:ensayar con un tipo desconocido falla y lista los tipos', function (): void {
    $this->artisan('importacion:ensayar', ['tipo' => 'no_existe', 'archivo' => 'x.csv'])
        ->expectsOutputToContain('cero4d_companias')
        ->assertFailed();
});

it('importacion:ejecutar registra y aplica; importacion:informe deja el CSV de rechazos', function (): void {
    FakeRegistros::instalar();
    $filas = Planillas::companias(1);
    $filas[] = ['', '', '', '', '', 'E5'];

    $this->artisan('importacion:ejecutar', ['tipo' => 'cero4d_companias', 'archivo' => Planillas::csv($filas)])
        ->expectsOutputToContain('estado aplicada')
        ->assertSuccessful();

    $importacion = Importacion::query()->sole();
    $salida = Planillas::ruta('csv');

    $this->artisan('importacion:informe', ['importacion' => $importacion->uuid, '--salida' => $salida])
        ->expectsOutputToContain('1 fila(s)')
        ->assertSuccessful();

    expect(file($salida, FILE_IGNORE_NEW_LINES))->toHaveCount(2);

    $this->artisan('importacion:corridas')->expectsOutputToContain($importacion->uuid)->assertSuccessful();
});

it('importacion:ejecutar --solo-validar deja la vista previa y importacion:aplicar la confirma', function (): void {
    $fake = FakeRegistros::instalar();

    $this->artisan('importacion:ejecutar', ['tipo' => 'cero4d_companias', 'archivo' => Planillas::csv(Planillas::companias(2)), '--solo-validar' => true])
        ->expectsOutputToContain('estado validada')
        ->assertSuccessful();

    expect($fake->llamadas)->toBe(0);

    $this->artisan('importacion:aplicar', ['importacion' => Importacion::query()->sole()->uuid])
        ->expectsOutputToContain('estado aplicada')
        ->assertSuccessful();

    expect($fake->companias)->toHaveCount(2);
});

it('importacion:inspeccionar no muestra un encabezado que no reconoce (puede ser un dato)', function (): void {
    $ruta = Planillas::xlsx(['Hoja1' => [['B2-0000', 'Cliente Ficticio Sin Titulos'], ['B2-0001', 'Otro']]]);

    $this->artisan('importacion:inspeccionar', ['archivo' => $ruta])
        ->expectsOutputToContain('no reconocido')
        ->doesntExpectOutputToContain('Cliente Ficticio Sin Titulos')
        ->assertSuccessful();

    $this->artisan('importacion:inspeccionar', ['archivo' => Planillas::xlsHtml([['Dominio', 'Detalle'], ['ZZ999ZZ', 'x']])])
        ->expectsOutputToContain('Dominio')
        ->doesntExpectOutputToContain('ZZ999ZZ')
        ->assertSuccessful();
});
