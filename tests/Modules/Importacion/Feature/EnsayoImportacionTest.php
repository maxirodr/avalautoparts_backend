<?php

declare(strict_types=1);

use App\Modules\Importacion\Application\Actions\SimulateImportacionAction;
use App\Modules\Importacion\Application\Data\ImportarArchivoData;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Models\Importacion;
use App\Modules\Importacion\Domain\Models\ImportacionFila;
use Tests\Modules\Importacion\Support\Planillas;

afterEach(fn () => Planillas::limpiar());

function ensayar(TipoImportacion $tipo, string $ruta, ?string $informe = null): App\Modules\Importacion\Application\Data\InformeImportacion
{
    return app(SimulateImportacionAction::class)->execute(new ImportarArchivoData($tipo, $ruta, basename($ruta)), $informe);
}

it('el ensayo cuenta filas leídas, válidas y rechazadas por motivo sin escribir nada en la base', function (): void {
    $filas = Planillas::companias(3);
    $filas[] = ['', Planillas::cuit(50), 'x@ficticia.test', '', '', 'E50'];
    $filas[] = ['Aseguradora Ficticia 51', '30-1', 'no-es-correo', '', '', 'E51'];

    $informe = ensayar(TipoImportacion::Companias, Planillas::csv($filas));

    expect($informe->leidas)->toBe(5)
        ->and($informe->validas)->toBe(3)
        ->and($informe->rechazadas)->toBe(2)
        ->and($informe->rechazosPorMotivo)->toBe(['falta_razon_social' => 1, 'invalido_cuit' => 1, 'invalido_email' => 1])
        ->and($informe->filasPorMotivo['falta_razon_social'])->toBe([5])
        ->and($informe->porcentajeRechazado())->toBe(40.0)
        ->and(Importacion::query()->count())->toBe(0)
        ->and(ImportacionFila::query()->count())->toBe(0);
});

it('las compañías duplicadas no se cargan ninguna: se informan para que el cliente decida', function (): void {
    $filas = Planillas::companias(2);
    $filas[] = ['ASEGURADORA  FICTICIA 1', Planillas::cuit(90), '', '', '', 'E90'];
    $filas[] = ['Otra Aseguradora Ficticia', Planillas::cuit(2), '', '', '', 'E91'];

    $informe = ensayar(TipoImportacion::Companias, Planillas::csv($filas));

    expect($informe->validas)->toBe(0)
        ->and($informe->rechazosPorMotivo)->toBe(['duplicada_razon_social' => 2, 'duplicada_cuit' => 2])
        ->and($informe->filasPorMotivo['duplicada_razon_social'])->toBe([2, 4])
        ->and($informe->filasPorMotivo['duplicada_cuit'])->toBe([3, 5]);
});

it('una planilla sin las columnas obligatorias se rechaza entera', function (): void {
    ensayar(TipoImportacion::Companias, Planillas::csv([['Columna Ficticia'], ['x']]));
})->throws(ImportacionException::class, 'razon_social');

it('un tipo sin importador todavía lo dice', function (): void {
    ensayar(TipoImportacion::ListaPrecios, Planillas::csv([['Pieza'], ['x']]));
})->throws(ImportacionException::class, 'Todavía no hay un importador');

it('el ensayo deja, si se pide, el informe de filas rechazadas con su motivo', function (): void {
    $filas = Planillas::companias(1);
    $filas[] = ['=HYPERLINK("x")', '30-1', '', '', '', 'E9'];
    $salida = Planillas::ruta('csv');

    ensayar(TipoImportacion::Companias, Planillas::csv($filas), $salida);

    $lineas = array_map(fn (string $l): array => str_getcsv($l, ';', '"', ''), file($salida, FILE_IGNORE_NEW_LINES) ?: []);

    expect($lineas)->toHaveCount(2)
        ->and($lineas[0])->toBe(["\u{FEFF}Fila", 'Motivo', 'Detalle', 'Razón Social', 'Cuit', 'Mail', 'Dirección', 'Teléfono', 'Id'])
        ->and($lineas[1][0])->toBe('3')
        ->and($lineas[1][1])->toBe('invalido_cuit')
        ->and($lineas[1][3])->toBe("'=HYPERLINK(\"x\")");
});

it('el ensayo lee el .xls HTML del sistema actual igual que un xlsx', function (): void {
    $filas = Planillas::companias(2);
    $informe = ensayar(TipoImportacion::Companias, Planillas::xlsHtml($filas));

    expect($informe->leidas)->toBe(2)->and($informe->validas)->toBe(2);
});

it('la grilla de mensajes no admite dos textos para el mismo movimiento', function (): void {
    $informe = ensayar(TipoImportacion::MensajesTracking, Planillas::csv([
        ['Movimiento', 'Mensaje'],
        ['Vehículo retirado', 'Texto ficticio 1'],
        ['VEHICULO RETIRADO', 'Texto ficticio 2'],
        ['Planilla enviada', 'Texto ficticio 3'],
    ]));

    expect($informe->validas)->toBe(1)->and($informe->rechazosPorMotivo)->toBe(['duplicada_movimiento' => 2]);
});
