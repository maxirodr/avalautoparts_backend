<?php

declare(strict_types=1);

use App\Modules\Tramites\Domain\Catalogo\IndiceCatalogo;
use App\Modules\Tramites\Domain\Catalogo\PiezaDelIndice;
use App\Modules\Tramites\Domain\Planillas\EncabezadoPlanilla;
use App\Modules\Tramites\Domain\Planillas\Lectura\ArmarInformeLectura;
use App\Modules\Tramites\Domain\Planillas\Lectura\AvisoLectura;
use App\Modules\Tramites\Domain\Planillas\Lectura\EstadoRenglon;
use App\Modules\Tramites\Domain\Planillas\Lectura\InformeLectura;
use App\Modules\Tramites\Domain\Planillas\Lectura\MotivoRenglon;
use App\Modules\Tramites\Domain\Planillas\PlanillaLeida;
use App\Modules\Tramites\Domain\Planillas\RenglonPlanilla;
use App\Modules\Tramites\Domain\Planillas\TipoPlanillaEnte;

/** @param list<array{0: string, 1: string}> $renglones descripción, número */
function informeDe(TipoPlanillaEnte $tipo, array $renglones, array $sinUbicar = []): InformeLectura
{
    $catalogo = new IndiceCatalogo([
        new PiezaDelIndice(1, 'ALTERNADOR', true),
        new PiezaDelIndice(2, 'CAPOT (SIN LA TRABA)', true),
        new PiezaDelIndice(3, 'ANTENA', false),
    ]);

    $planilla = new PlanillaLeida(
        $tipo,
        new EncabezadoPlanilla,
        array_map(fn (array $r): RenglonPlanilla => new RenglonPlanilla($r[0], $r[1], 1), $renglones),
        $sinUbicar,
        1,
    );

    return (new ArmarInformeLectura)->armar($planilla, $catalogo);
}

it('un renglón con oblea del formato de la planilla y pieza activa del catálogo queda listo', function (): void {
    $informe = informeDe(TipoPlanillaEnte::Baja04d, [['ALTERNADOR', '0099000101'], ['CAPOT', '0099000102']]);

    expect($informe->cantidad(EstadoRenglon::Listo))->toBe(2)
        ->and($informe->renglones[1]->correspondencia->pieza?->id)->toBe(2)
        ->and($informe->renglones[1]->descripcion->condicion())->toBeNull()
        ->and($informe->avisos)->toBe([]);
});

it('una oblea de otro formato que el de la planilla es un error del renglón', function (): void {
    $informe = informeDe(TipoPlanillaEnte::Baja04d, [['ALTERNADOR', 'AB00000001']]);

    expect($informe->renglones[0]->estado())->toBe(EstadoRenglon::ConError)
        ->and($informe->renglones[0]->motivos)->toBe([MotivoRenglon::FormatoInesperado]);
});

it('dos renglones con la misma oblea, aunque cambien los ceros, se bloquean y van a revisión', function (): void {
    $informe = informeDe(TipoPlanillaEnte::Ipv, [['ALTERNADOR', 'AB00000001'], ['CAPOT', 'ab-00000001']]);

    expect($informe->cantidad(EstadoRenglon::ConError))->toBe(2)
        ->and($informe->renglones[0]->motivos)->toContain(MotivoRenglon::ObleaRepetida)
        ->and($informe->renglones[1]->motivos)->toContain(MotivoRenglon::ObleaRepetida);
});

it('lo que no cierra con el catálogo queda a revisar, no se descarta', function (string $descripcion, MotivoRenglon $motivo): void {
    $informe = informeDe(TipoPlanillaEnte::Ipv, [[$descripcion, 'AB00000001']]);

    expect($informe->renglones[0]->estado())->toBe(EstadoRenglon::ARevisar)
        ->and($informe->renglones[0]->motivos)->toBe([$motivo]);
})->with([
    'sin correspondencia' => ['PIEZA QUE NO EXISTE', MotivoRenglon::DescripcionSinCorrespondencia],
    'pieza que Aval no pide hoy' => ['ANTENA', MotivoRenglon::PiezaNoPedida],
    'número sin descripción' => ['', MotivoRenglon::SinDescripcion],
]);

it('un número que no es oblea es un error del renglón', function (): void {
    expect(informeDe(TipoPlanillaEnte::Ipv, [['ALTERNADOR', 'AB0000001']])->renglones[0]->motivos)
        ->toBe([MotivoRenglon::NumeroInvalido]);
});

it('avisa si los números no forman un bloque contiguo o si quedó texto sin ubicar', function (): void {
    $informe = informeDe(TipoPlanillaEnte::Ipv, [['ALTERNADOR', 'AB00000001'], ['CAPOT', 'AB00000003']], ['TEXTO SUELTO']);

    expect($informe->avisos)->toBe([AvisoLectura::BloqueNoContiguo, AvisoLectura::TextoSinUbicar])
        ->and($informe->cantidad(EstadoRenglon::Listo))->toBe(2);
});

it('el bloque se valida sin importar el orden impreso', function (): void {
    expect(informeDe(TipoPlanillaEnte::Ipv, [['ALTERNADOR', 'AB00000002'], ['CAPOT', 'AB00000001']])->avisos)->toBe([]);
});

it('avisa si la planilla no trae renglones', function (): void {
    expect(informeDe(TipoPlanillaEnte::Ipv, [])->avisos)->toBe([AvisoLectura::SinRenglones]);
});
