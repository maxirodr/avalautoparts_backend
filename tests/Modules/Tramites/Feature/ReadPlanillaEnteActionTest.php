<?php

declare(strict_types=1);

use App\Modules\Tramites\Application\Actions\ReadPlanillaEnteAction;
use App\Modules\Tramites\Application\Data\ReadPlanillaEnteData;
use App\Modules\Tramites\Database\Seeders\PiezasCatalogoSeeder;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Planillas\Lectura\EstadoRenglon;
use App\Modules\Tramites\Domain\Planillas\Lectura\MotivoRenglon;
use App\Modules\Tramites\Domain\Planillas\Pdf\PlanillaIlegible;
use Symfony\Component\Process\ExecutableFinder;
use Tests\Fixtures\Tramites\HojasFicticias;
use Tests\Fixtures\Tramites\PlanillasFicticias;

/*
| De punta a punta con poppler real: el PDF ficticio se genera, se lee con pdftotext -bbox,
| se elige el parser y se busca cada pieza en el catálogo sembrado.
*/

beforeEach(function (): void {
    $directorio = (string) config('tramites.planilla_ente.poppler_bin_dir');
    $pdftotext = $directorio === ''
        ? (new ExecutableFinder)->find('pdftotext')
        : (is_file($directorio.'/pdftotext') || is_file($directorio.'/pdftotext.exe') ? 'ok' : null);

    if ($pdftotext === null) {
        $this->markTestSkipped('poppler-utils no está instalado (POPPLER_BIN_DIR o PATH).');
    }

    $this->seed(PiezasCatalogoSeeder::class);
    PiezaCatalogo::query()->update(['activo' => true]);
});

function leerPlanillaFicticia(string $contenido): App\Modules\Tramites\Domain\Planillas\Lectura\InformeLectura
{
    $ruta = tempnam(sys_get_temp_dir(), 'planilla');
    file_put_contents($ruta, $contenido);

    try {
        return app(ReadPlanillaEnteAction::class)->execute(new ReadPlanillaEnteData($ruta));
    } finally {
        unlink($ruta);
    }
}

it('lee la planilla del 04D y cada pieza queda con su oblea y su pieza del catálogo', function (): void {
    $fixture = PlanillasFicticias::baja04d();

    $informe = leerPlanillaFicticia($fixture['hojas']->pdf());

    $leido = [];
    foreach ($informe->con(EstadoRenglon::Listo) as $renglon) {
        $leido[$renglon->numero?->valor()] = PiezaCatalogo::query()->findOrFail($renglon->correspondencia->pieza?->id)->codigo_oficial;
    }
    $esperado = array_column($fixture['renglones'], 'codigo', 'numero');
    ksort($leido);
    ksort($esperado);

    expect($informe->planilla->paginas)->toBe(2)
        ->and($informe->cantidad(EstadoRenglon::Listo))->toBe(41)
        ->and($leido)->toBe($esperado)
        ->and($informe->planilla->encabezado->dominio)->toBe(PlanillasFicticias::DOMINIO)
        ->and($informe->avisos)->toBe([]);
});

it('lee la planilla del IPV con sus 86 piezas', function (): void {
    $fixture = PlanillasFicticias::ipv();

    $informe = leerPlanillaFicticia($fixture['hojas']->pdf());

    $leido = [];
    foreach ($informe->con(EstadoRenglon::Listo) as $renglon) {
        $leido[$renglon->numero?->valor()] = PiezaCatalogo::query()->findOrFail($renglon->correspondencia->pieza?->id)->codigo_oficial;
    }
    $esperado = array_column($fixture['renglones'], 'codigo', 'numero');
    ksort($leido);
    ksort($esperado);

    expect($informe->cantidad(EstadoRenglon::Listo))->toBe(86)
        ->and($leido)->toBe($esperado)
        ->and($informe->planilla->encabezado->automotor?->anio)->toBe('2099');
});

it('lo que Aval no pide hoy queda a revisar', function (): void {
    PiezaCatalogo::query()->where('codigo_oficial', '0010')->update(['activo' => false]);

    $informe = leerPlanillaFicticia(PlanillasFicticias::baja04d()['hojas']->pdf());

    expect($informe->cantidad(EstadoRenglon::ARevisar))->toBe(1)
        ->and($informe->con(EstadoRenglon::ARevisar)[0]->motivos)->toBe([MotivoRenglon::PiezaNoPedida]);
});

it('rechaza lo que no se puede leer, con un motivo claro', function (callable $preparar, string $codigo): void {
    $contenido = $preparar();

    try {
        leerPlanillaFicticia($contenido);
        $this->fail('Tenía que rechazar la planilla.');
    } catch (PlanillaIlegible $error) {
        expect($error->codigo)->toBe($codigo);
    }
})->with([
    'no es un PDF' => [fn (): string => 'esto no es un pdf', 'planilla_no_es_pdf'],
    'es una imagen (sin texto)' => [fn (): string => (new HojasFicticias)->hojas(1)->pdf(), 'planilla_es_imagen'],
    'no es una planilla del ente' => [fn (): string => (new HojasFicticias)->texto(1, 40, 40, 'OTRO DOCUMENTO')->pdf(), 'planilla_formato_no_reconocido'],
    'demasiadas hojas' => [function (): string {
        config(['tramites.planilla_ente.maximo_paginas' => 1]);

        return PlanillasFicticias::baja04d()['hojas']->pdf();
    }, 'planilla_demasiadas_hojas'],
    'demasiado grande' => [function (): string {
        config(['tramites.planilla_ente.maximo_bytes' => 100]);

        return PlanillasFicticias::baja04d()['hojas']->pdf();
    }, 'planilla_demasiado_grande'],
]);
