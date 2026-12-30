<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\CasoMigrado;
use App\Modules\Casos\Contracts\NumeracionDelRp;
use App\Modules\Casos\Contracts\RegistroCasosMigrados;
use App\Shared\Exceptions\ReglaDeNegocioException;

beforeEach(function (): void {
    sembrarBase();
});

function numeracion(): NumeracionDelRp
{
    return app(NumeracionDelRp::class);
}

function migrarRp(int $rp): void
{
    app(RegistroCasosMigrados::class)->registrar(new CasoMigrado(rp: $rp, tipoCaso: 'baja_04d', dominio: 'ZZ'.$rp), null);
}

it('sin casos no hay RP cargado y el próximo es el primero', function (): void {
    expect(numeracion()->mayorCargado())->toBeNull()
        ->and(numeracion()->siguiente())->toBe(1);
});

it('el mayor cargado es el mayor RP de los casos, migrados o nuevos', function (): void {
    migrarRp(700010);
    migrarRp(700003);

    expect(numeracion()->mayorCargado())->toBe(700010)
        ->and(numeracion()->siguiente())->toBe(700011);
});

it('el próximo caso nuevo sigue desde el número elegido', function (): void {
    migrarRp(700010);

    numeracion()->continuarDesde(RP_DE_PRUEBA);

    expect(numeracion()->siguiente())->toBe(RP_DE_PRUEBA)
        ->and(casoDePrueba()->rp)->toBe(RP_DE_PRUEBA)
        ->and(numeracion()->mayorCargado())->toBe(RP_DE_PRUEBA);
});

it('rechaza seguir desde un RP ya usado', function (int $numero): void {
    migrarRp(700010);

    expect(fn () => numeracion()->continuarDesde($numero))
        ->toThrow(fn (ReglaDeNegocioException $e) => expect($e->regla)->toBe('rp_ya_usado')
            ->and($e->detalle())->toBe("El RP {$numero} ya está usado: el próximo tiene que ser mayor a 700010.")
            ->and($e->detalle())->not->toMatch('/\b(E\d|RN|DN|IMP)-/'));

    expect(numeracion()->siguiente())->toBe(700011);
})->with([700010, 5]);

it('no vuelve a dar un número que la numeración ya entregó', function (): void {
    rpDesdeElRangoDePrueba();

    expect(fn () => numeracion()->continuarDesde(500))
        ->toThrow(ReglaDeNegocioException::class, 'El RP 500 ya está usado: el próximo tiene que ser mayor a '.(RP_DE_PRUEBA - 1).'.');

    expect(numeracion()->siguiente())->toBe(RP_DE_PRUEBA);
});
