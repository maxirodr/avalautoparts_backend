<?php

declare(strict_types=1);

use App\Modules\Tramites\Domain\Planillas\Parsers\ParserPlanillaIpv;
use App\Modules\Tramites\Domain\Planillas\TipoPlanillaEnte;
use Tests\Fixtures\Tramites\PlanillasFicticias;

it('reconoce el listado de piezas recuperadas del IPV', function (): void {
    expect((new ParserPlanillaIpv)->reconoce(PlanillasFicticias::ipv()['hojas']->documento()))->toBeTrue();
});

it('lee el encabezado del IPV con los datos del automotor', function (): void {
    $encabezado = (new ParserPlanillaIpv)->leer(PlanillasFicticias::ipv()['hojas']->documento())->encabezado;

    expect($encabezado->dominio)->toBe(PlanillasFicticias::DOMINIO)
        ->and($encabezado->numeroTramite)->toBe(PlanillasFicticias::TRAMITE_IPV)
        ->and($encabezado->fecha)->toBe('1/1/2099')
        ->and($encabezado->certificadoBaja)->toBeNull()
        ->and($encabezado->automotor?->marca)->toBe('MARCA DE PRUEBA')
        ->and($encabezado->automotor?->tipo)->toBe('PICK-UP')
        ->and($encabezado->automotor?->modelo)->toBe('MODELO FICTICIO 4X2')
        ->and($encabezado->automotor?->anio)->toBe('2099')
        ->and($encabezado->automotor?->marcaMotor)->toBe('MARCA DE PRUEBA')
        ->and($encabezado->automotor?->numeroMotor)->toBe('MOTOR FICTICIO 001')
        ->and($encabezado->automotor?->marcaChasis)->toBe('MARCA DE PRUEBA')
        ->and($encabezado->automotor?->numeroChasis)->toBe('CHASISFICTICIO0001');
});

it('lee número → descripción en las dos columnas, con la condición entre paréntesis', function (): void {
    $fixture = PlanillasFicticias::ipv();
    $planilla = (new ParserPlanillaIpv)->leer($fixture['hojas']->documento());

    $leido = array_column(array_map(fn ($r): array => ['n' => $r->numeroOriginal, 'd' => $r->descripcionOriginal], $planilla->renglones), 'd', 'n');
    $esperado = array_column($fixture['renglones'], 'descripcion', 'numero');
    ksort($leido);
    ksort($esperado);

    expect($planilla->tipo)->toBe(TipoPlanillaEnte::Ipv)
        ->and($planilla->paginas)->toBe(2)
        ->and($planilla->renglones)->toHaveCount(86)
        ->and($leido)->toBe($esperado)
        ->and($leido)->toContain('CAPOT (SIN LA TRABA)')
        ->and($planilla->textoSinUbicar)->toBe([]);
});
