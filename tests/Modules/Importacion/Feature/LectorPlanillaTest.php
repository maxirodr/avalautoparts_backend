<?php

declare(strict_types=1);

use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Planilla\FilaPlanilla;
use App\Modules\Importacion\Domain\Planilla\FormatoPlanilla;
use App\Modules\Importacion\Domain\Planilla\LectorPlanilla;
use Tests\Modules\Importacion\Support\Planillas;

afterEach(fn () => Planillas::limpiar());

/** @return list<FilaPlanilla> */
function leerFilas(string $ruta, ?string $hoja = null): array
{
    $filas = [];

    foreach (app(LectorPlanilla::class)->abrir($ruta, $hoja)->filas() as $fila) {
        $filas[] = $fila;
    }

    return $filas;
}

it('lee un xlsx conservando el número de fila real aunque haya filas vacías', function (): void {
    $ruta = Planillas::xlsx(['Marcas' => [['Marca', 'Modelo'], ['Marca Ficticia A', 'Modelo 1'], [null, null], ['Marca Ficticia B', 'Modelo 2']]]);

    $planilla = app(LectorPlanilla::class)->abrir($ruta);
    $filas = leerFilas($ruta);

    expect($planilla->formato)->toBe(FormatoPlanilla::Xlsx)
        ->and($planilla->encabezados)->toBe(['Marca', 'Modelo'])
        ->and(array_map(fn (FilaPlanilla $f): int => $f->numero, $filas))->toBe([2, 4])
        ->and($filas[1]->celdas)->toBe(['Marca' => 'Marca Ficticia B', 'Modelo' => 'Modelo 2']);
});

it('lee la hoja pedida de un xlsx y avisa si no existe', function (): void {
    $ruta = Planillas::xlsx(['Primera' => [['Marca'], ['Marca Ficticia A']], 'Segunda' => [['Marca'], ['Marca Ficticia Z']]]);

    expect(leerFilas($ruta, 'Segunda')[0]->celdas['Marca'])->toBe('Marca Ficticia Z');

    app(LectorPlanilla::class)->abrir($ruta, 'No existe');
})->throws(ImportacionException::class, 'no tiene una hoja');

it('un CUIT guardado como número en el xlsx se lee completo', function (): void {
    $cuit = Planillas::cuit(7);
    $ruta = Planillas::xlsx(['Hoja1' => [['Razón Social', 'Cuit'], ['Aseguradora Ficticia', (float) $cuit]]]);

    expect(leerFilas($ruta)[0]->celdas['Cuit'])->toBe($cuit);
});

it('lee un csv separado por punto y coma en Windows-1252', function (): void {
    $ruta = Planillas::csv([['Razón Social', 'Teléfono'], ['Compañía Ficticia Ñandú', '0000']], ';', windows1252: true);

    $planilla = app(LectorPlanilla::class)->abrir($ruta);

    expect($planilla->formato)->toBe(FormatoPlanilla::Csv)
        ->and($planilla->encabezados)->toBe(['Razón Social', 'Teléfono'])
        ->and(leerFilas($ruta)[0]->celdas['Razón Social'])->toBe('Compañía Ficticia Ñandú');
});

it('lee el .xls del sistema actual como la tabla HTML que es', function (): void {
    $ruta = Planillas::xlsHtml([['Dominio', 'Detalle'], ['ZZ999ZZ', 'Marca Ficticia &amp; Cía'], ['', 'Nro Motor 00000000']]);

    $planilla = app(LectorPlanilla::class)->abrir($ruta);
    $filas = leerFilas($ruta);

    expect($planilla->formato)->toBe(FormatoPlanilla::TablaHtml)
        ->and($planilla->encabezados)->toBe(['Dominio', 'Detalle'])
        ->and($filas)->toHaveCount(2)
        ->and($filas[0]->numero)->toBe(2)
        ->and($filas[1]->celdas)->toBe(['Dominio' => '', 'Detalle' => 'Nro Motor 00000000']);
});

it('rechaza un Excel 97-2003 binario con un mensaje que dice qué hacer', function (): void {
    app(LectorPlanilla::class)->abrir(Planillas::binario("\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 64)));
})->throws(ImportacionException::class, 'guardarlo como .xlsx');

it('avisa si el archivo no existe', function (): void {
    app(LectorPlanilla::class)->abrir(sys_get_temp_dir().'/no-existe-'.uniqid().'.xlsx');
})->throws(ImportacionException::class, 'No se pudo leer el archivo');
