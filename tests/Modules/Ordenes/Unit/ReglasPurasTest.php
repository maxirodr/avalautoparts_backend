<?php

declare(strict_types=1);

use App\Modules\Ordenes\Domain\Enums\AreaDesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\MotivoRechazo;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Stock\Contracts\PiezaParaDesarmar;
use Carbon\CarbonImmutable;

/* Reglas que no necesitan la base (§6.5). */

it('la orden está abierta hasta que queda lista o rechazada', function (): void {
    expect(EstadoOrden::abiertas())->toBe(['esperando_autorizacion', 'pedida', 'esperando_auto', 'en_desarme'])
        ->and(EstadoOrden::Lista->abierta())->toBeFalse()
        ->and(EstadoOrden::Rechazada->abierta())->toBeFalse();
});

it('los estados de la orden se leen con las palabras del documento', function (): void {
    expect(array_map(fn (EstadoOrden $e): string => $e->etiquetaInicial(), [EstadoOrden::Pedida, EstadoOrden::EnDesarme, EstadoOrden::Lista, EstadoOrden::EsperandoAuto]))
        ->toBe(['Pedida', 'En desarme', 'Lista', 'Esperando el auto']);
});

it('solo la pieza rota y la que no está en el vehículo corrigen el stock', function (): void {
    expect(array_map(fn (MotivoRechazo $m): bool => $m->corrigeElStock(), MotivoRechazo::cases()))->toBe([true, false, true, false])
        ->and(array_map(fn (MotivoRechazo $m): string => $m->etiquetaInicial(), MotivoRechazo::cases()))
        ->toBe(['La pieza estaba rota', 'No era la pieza pedida', 'No está en el vehículo', 'Otro motivo']);
});

it('cada área de desarme se hace donde la ubicación tiene esa función', function (): void {
    expect(AreaDesarme::Exterior->funcion())->toBe(FuncionUbicacion::DesarmaExterior)
        ->and(AreaDesarme::Interior->funcion())->toBe(FuncionUbicacion::DesarmaInterior);
});

it('el tiempo de respuesta de una consulta va de la pregunta a la primera respuesta del buscador', function (): void {
    $pregunta = CarbonImmutable::parse('2026-12-30 09:02:00');
    $consulta = (new ConsultaBuscador)->forceFill(['created_at' => $pregunta, 'respondida_at' => null]);

    expect($consulta->minutosDeRespuesta())->toBeNull();
    $consulta->forceFill(['respondida_at' => $pregunta->addMinutes(26)->addSeconds(40)]);
    expect($consulta->minutosDeRespuesta())->toBe(26);
});

it('la pieza con documentación necesita el trámite; la que no lleva documentación, no', function (): void {
    $pieza = fn (string $situacion, string $confirmacion): PiezaParaDesarmar => new PiezaParaDesarmar(1, 'uuid', 1, 95001, 1, $situacion, $confirmacion, 'disponible', true, false);

    expect($pieza('puesta', 'sugerida'))->estaPuesta()->toBeTrue()->estaAConfirmar()->toBeTrue()->estaDescartada()->toBeFalse()
        ->and($pieza('desarmada', 'descartada'))->estaPuesta()->toBeFalse()->estaDescartada()->toBeTrue();
});
