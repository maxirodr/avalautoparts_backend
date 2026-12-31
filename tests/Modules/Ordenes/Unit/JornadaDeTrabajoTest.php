<?php

declare(strict_types=1);

use App\Modules\Ordenes\Domain\Rules\JornadaDeTrabajo;
use Carbon\CarbonImmutable;

/*
| DH-40 · §6.5 «cuando una pieza lleva demasiado tiempo esperando»: el tiempo que cuenta es el de trabajo. Franja de
| 8:30 a 17:30 en días hábiles; el lunes 1 de marzo de 2027 abre una semana sin feriados salvo el que se indique.
*/

const ZONA = 'America/Argentina/Buenos_Aires';

function jornada(array $feriados = [], string $desde = '08:30', string $hasta = '17:30'): JornadaDeTrabajo
{
    return new JornadaDeTrabajo($desde, $hasta, ZONA, fn (CarbonImmutable $dia): bool => ! $dia->isWeekend() && ! in_array($dia->toDateString(), $feriados, true));
}

function momento(string $cuando): CarbonImmutable
{
    return CarbonImmutable::parse($cuando, ZONA);
}

it('en la misma jornada cuenta los minutos corridos', function (): void {
    expect(jornada()->pasaron(120, momento('2027-03-01 10:00'), momento('2027-03-01 11:59')))->toBeFalse()
        ->and(jornada()->pasaron(120, momento('2027-03-01 10:00'), momento('2027-03-01 12:00')))->toBeTrue()
        ->and(jornada()->hace(120, momento('2027-03-01 12:00')))->toEqual(momento('2027-03-01 10:00'));
});

it('la noche no cuenta: la pedida a última hora no amanece demorada', function (): void {
    $pedida = momento('2027-03-01 17:00');

    expect(jornada()->pasaron(120, $pedida, momento('2027-03-02 08:30')))->toBeFalse()
        ->and(jornada()->pasaron(120, $pedida, momento('2027-03-02 09:59')))->toBeFalse()
        ->and(jornada()->pasaron(120, $pedida, momento('2027-03-02 10:00')))->toBeTrue();
});

it('el fin de semana no cuenta', function (): void {
    $pedida = momento('2027-03-05 16:30');

    expect(jornada()->pasaron(120, $pedida, momento('2027-03-07 23:00')))->toBeFalse()
        ->and(jornada()->pasaron(120, $pedida, momento('2027-03-08 09:29')))->toBeFalse()
        ->and(jornada()->pasaron(120, $pedida, momento('2027-03-08 09:30')))->toBeTrue();
});

it('el feriado no cuenta', function (): void {
    $pedida = momento('2027-03-01 17:00');
    $conFeriado = jornada(['2027-03-02']);

    expect($conFeriado->pasaron(120, $pedida, momento('2027-03-02 16:00')))->toBeFalse()
        ->and($conFeriado->pasaron(120, $pedida, momento('2027-03-03 09:59')))->toBeFalse()
        ->and($conFeriado->pasaron(120, $pedida, momento('2027-03-03 10:00')))->toBeTrue();
});

it('la pedida fuera de la franja empieza a contar cuando abre la jornada siguiente', function (string $pedida): void {
    expect(jornada()->pasaron(120, momento($pedida), momento('2027-03-02 10:29')))->toBeFalse()
        ->and(jornada()->pasaron(120, momento($pedida), momento('2027-03-02 10:30')))->toBeTrue();
})->with(['a la noche' => '2027-03-01 21:15', 'a la madrugada' => '2027-03-02 06:00', 'justo al cierre' => '2027-03-01 17:30']);

it('una espera más larga que la jornada junta varios días de trabajo', function (): void {
    // 9 horas por día: 1.200 minutos son dos jornadas (1.080) y 120 minutos más.
    expect(jornada()->hace(1200, momento('2027-03-10 17:30')))->toEqual(momento('2027-03-08 15:30'));
});

it('devuelve el momento en la zona horaria en que se preguntó', function (): void {
    $ahora = momento('2027-03-02 10:00')->setTimezone('UTC');

    $limite = jornada()->hace(120, $ahora);

    expect($limite?->getTimezone()->getName())->toBe('UTC')->and($limite)->toEqual(momento('2027-03-01 17:00'));
});

it('si no hay tiempo de trabajo hacia atrás, nada esperó demasiado', function (): void {
    $sinDiasHabiles = new JornadaDeTrabajo('08:30', '17:30', ZONA, fn (): bool => false);

    expect($sinDiasHabiles->hace(120, momento('2027-03-02 10:00')))->toBeNull()
        ->and($sinDiasHabiles->pasaron(120, momento('2020-01-01 10:00'), momento('2027-03-02 10:00')))->toBeFalse();
});

it('la franja tiene que abrir antes de cerrar y estar escrita como hora', function (string $desde, string $hasta): void {
    expect(JornadaDeTrabajo::valida($desde, $hasta))->toBeFalse()
        ->and(fn () => jornada([], $desde, $hasta))->toThrow(InvalidArgumentException::class);
})->with([['17:30', '08:30'], ['09:00', '09:00'], ['8.30', '17:30'], ['08:30', '25:00'], ['', '']]);

it('la franja de arranque es válida', function (): void {
    expect(JornadaDeTrabajo::valida('08:30', '17:30'))->toBeTrue();
});
