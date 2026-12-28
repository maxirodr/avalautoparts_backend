<?php

declare(strict_types=1);

beforeEach(fn () => sembrarBase());

it('las pantallas de Casos están en el inicio: Administración abre en casos y Depósito en logística', function (string $rol, string $clave, string $nombre): void {
    actingAsRolInicial($rol);

    $this->getJson('/api/v1/identidad/inicio')->assertOk()
        ->assertJsonPath('data.abre', ['clave' => $clave, 'nombre' => $nombre])
        ->assertJsonPath('data.accesos.0.clave', $clave);
})->with([
    ['Administración', 'casos', 'Casos'],
    ['Depósito y logística', 'logistica', 'Logística de vehículos'],
]);
