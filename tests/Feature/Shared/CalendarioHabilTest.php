<?php

declare(strict_types=1);

use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Calendario\Feriado;
use Carbon\CarbonImmutable;

it('cuenta días hábiles salteando fines de semana y feriados', function (): void {
    Feriado::query()->create(['fecha' => '2027-01-05', 'descripcion' => 'Feriado de prueba']);
    $viernes = CarbonImmutable::parse('2027-01-01 10:00', CalendarioHabil::ZONA_HORARIA);

    // lun 4, (mar 5 feriado), mié 6, jue 7, vie 8, (sáb/dom), lun 11
    expect(app(CalendarioHabil::class)->sumarDiasHabiles($viernes, 5)->toDateString())->toBe('2027-01-11')
        ->and(app(CalendarioHabil::class)->esHabil(CarbonImmutable::parse('2027-01-05 12:00', CalendarioHabil::ZONA_HORARIA)))->toBeFalse();
});
