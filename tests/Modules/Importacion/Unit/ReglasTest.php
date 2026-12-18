<?php

declare(strict_types=1);

use App\Modules\Importacion\Domain\Rules\Cuit;
use App\Modules\Importacion\Domain\Rules\Emails;
use App\Modules\Importacion\Domain\Rules\Texto;
use App\Modules\Importacion\Infrastructure\Informe\InformeRechazosCsv;
use App\Modules\Importacion\Infrastructure\Planilla\Celdas;
use Tests\Modules\Importacion\Support\Planillas;

it('acepta un CUIT con su dígito verificador, con o sin guiones', function (): void {
    $cuit = Planillas::cuit(1);
    $conGuiones = substr($cuit, 0, 2).'-'.substr($cuit, 2, 8).'-'.substr($cuit, 10);

    expect(Cuit::normalizar($cuit))->toBe($cuit)
        ->and(Cuit::normalizar($conGuiones))->toBe($cuit);
});

it('rechaza un CUIT con el dígito verificador equivocado o sin 11 dígitos', function (): void {
    $cuit = Planillas::cuit(1);
    $malDigito = substr($cuit, 0, 10).(((int) $cuit[10] + 1) % 10);

    expect(Cuit::normalizar($malDigito))->toBeNull()
        ->and(Cuit::normalizar('3000000001'))->toBeNull()
        ->and(Cuit::normalizar('ZZ999ZZ'))->toBeNull();
});

it('compara encabezados sin tildes, mayúsculas ni espacios', function (): void {
    expect(Texto::claveEncabezado('  Razón  Social '))->toBe('razonsocial')
        ->and(Texto::claveEncabezado('E-MAIL'))->toBe('email');
});

it('separa varios correos de una misma celda y detecta los mal escritos', function (): void {
    $emails = Emails::separar('Uno@Ficticia.test; dos@ficticia.test');

    expect($emails)->toBe(['uno@ficticia.test', 'dos@ficticia.test'])
        ->and(Emails::todosValidos($emails))->toBeTrue()
        ->and(Emails::todosValidos(['sin-arroba.test']))->toBeFalse();
});

it('pasa a texto un número entero guardado como número sin notación científica', function (): void {
    expect(Celdas::texto(30000000017.0))->toBe('30000000017')
        ->and(Celdas::texto(12.5))->toBe('12.5')
        ->and(Celdas::texto(null))->toBe('');
});

it('nombra los encabezados vacíos y desambigua los repetidos', function (): void {
    expect(Celdas::encabezados(['Marca', '', 'Marca']))->toBe(['Marca', 'columna_2', 'Marca (2)']);
});

it('escapa en el informe CSV las celdas que Excel ejecutaría como fórmula', function (): void {
    expect(InformeRechazosCsv::escapar('=HYPERLINK("x")'))->toBe("'=HYPERLINK(\"x\")")
        ->and(InformeRechazosCsv::escapar('+54 0000'))->toBe("'+54 0000")
        ->and(InformeRechazosCsv::escapar('Aseguradora Ficticia'))->toBe('Aseguradora Ficticia');
});
