<?php

declare(strict_types=1);

use App\Modules\Tramites\Domain\Planillas\Parsers\ParserPlanilla04d;
use App\Modules\Tramites\Domain\Planillas\Parsers\ParserPlanillaIpv;
use App\Modules\Tramites\Domain\Planillas\RenglonPlanilla;
use App\Modules\Tramites\Domain\Planillas\TipoPlanillaEnte;
use Tests\Fixtures\Tramites\PlanillasFicticias;

it('reconoce la planilla del 04D y no la del IPV', function (): void {
    expect((new ParserPlanilla04d)->reconoce(PlanillasFicticias::baja04d()['hojas']->documento()))->toBeTrue()
        ->and((new ParserPlanilla04d)->reconoce(PlanillasFicticias::ipv()['hojas']->documento()))->toBeFalse()
        ->and((new ParserPlanillaIpv)->reconoce(PlanillasFicticias::baja04d()['hojas']->documento()))->toBeFalse();
});

it('lee el encabezado del 04D: certificado, control y dominio', function (): void {
    $planilla = (new ParserPlanilla04d)->leer(PlanillasFicticias::baja04d()['hojas']->documento());

    expect($planilla->tipo)->toBe(TipoPlanillaEnte::Baja04d)
        ->and($planilla->encabezado->certificadoBaja)->toBe(PlanillasFicticias::CERTIFICADO)
        ->and($planilla->encabezado->controlFormulario04d)->toBe(PlanillasFicticias::CONTROL_04D)
        ->and($planilla->encabezado->dominio)->toBe(PlanillasFicticias::DOMINIO)
        ->and($planilla->encabezado->automotor)->toBeNull();
});

it('empareja cada número con su descripción, aunque ocupe varios renglones y siga en otra hoja', function (): void {
    $fixture = PlanillasFicticias::baja04d();
    $planilla = (new ParserPlanilla04d)->leer($fixture['hojas']->documento());

    $leido = [];
    foreach ($planilla->renglones as $renglon) {
        $leido[$renglon->numeroOriginal] = $renglon->descripcionOriginal;
    }

    $esperado = array_column($fixture['renglones'], 'descripcion', 'numero');
    ksort($leido);
    ksort($esperado);

    expect($planilla->paginas)->toBe(2)
        ->and($planilla->renglones)->toHaveCount(41)
        ->and($leido)->toBe($esperado)
        ->and(array_map(fn (RenglonPlanilla $r): int => $r->pagina, $planilla->renglones))->toContain(2)
        ->and($planilla->textoSinUbicar)->toBe([]);
});
