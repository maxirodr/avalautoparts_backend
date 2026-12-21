<?php

declare(strict_types=1);

use App\Modules\Identidad\Domain\HorarioDeAcceso;
use Carbon\CarbonImmutable;

// 2026-12-21 es lunes; 2026-12-27, domingo.
const LUN_A_VIE = [['dias' => [1, 2, 3, 4, 5], 'desde' => '08:00', 'hasta' => '18:00']];

function permiteA(array $porRol, string $momento, bool $feriado = false): bool
{
    return HorarioDeAcceso::permite($porRol, CarbonImmutable::parse($momento, 'America/Argentina/Buenos_Aires'), $feriado);
}

it('la franja incluye la hora de entrada y no la de salida', function (string $hora, bool $entra): void {
    expect(permiteA([LUN_A_VIE], "2026-12-21 {$hora}"))->toBe($entra);
})->with([['07:59', false], ['08:00', true], ['17:59', true], ['18:00', false]]);

it('con varios roles vale la unión de sus horarios', function (): void {
    $noche = [['dias' => [1], 'desde' => '18:00', 'hasta' => '24:00']];

    expect(permiteA([LUN_A_VIE, $noche], '2026-12-21 23:59'))->toBeTrue()
        ->and(permiteA([LUN_A_VIE, $noche], '2026-12-21 10:00'))->toBeTrue()
        ->and(permiteA([LUN_A_VIE, $noche], '2026-12-22 23:00'))->toBeFalse();
});

it('un rol de cualquier horario gana la unión, y sin roles no hay restricción', function (): void {
    expect(permiteA([LUN_A_VIE, null], '2026-12-27 03:00'))->toBeTrue()
        ->and(permiteA([], '2026-12-27 03:00'))->toBeTrue()
        ->and(permiteA([[]], '2026-12-21 10:00'))->toBeFalse();
});

it('un feriado se trata como domingo', function (): void {
    $domingos = [['dias' => [7], 'desde' => '09:00', 'hasta' => '13:00']];

    expect(permiteA([LUN_A_VIE], '2026-12-21 10:00', feriado: true))->toBeFalse()
        ->and(permiteA([$domingos], '2026-12-21 10:00', feriado: true))->toBeTrue();
});

it('el horario se lee en palabras', function (): void {
    expect(HorarioDeAcceso::describir(null))->toBe('Cualquier horario')
        ->and(HorarioDeAcceso::describir(LUN_A_VIE))->toBe('lun a vie de 08:00 a 18:00')
        ->and(HorarioDeAcceso::describir([...LUN_A_VIE, ['dias' => [6, 7], 'desde' => '09:00', 'hasta' => '13:00']]))
        ->toBe('lun a vie de 08:00 a 18:00; sáb, dom de 09:00 a 13:00');
});
