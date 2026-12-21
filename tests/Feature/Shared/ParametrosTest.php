<?php

declare(strict_types=1);

use App\Modules\Posventa\Contracts\PosventaParametro;
use App\Modules\Tramites\Contracts\TramitesParametro;
use App\Modules\Ventas\Contracts\VentasParametro;
use App\Shared\Parametros\Parametro;
use App\Shared\Parametros\ParametroHistorial;
use App\Shared\Parametros\Parametros;
use App\Shared\Parametros\ParametroSinValorException;
use App\Shared\Parametros\SincronizarParametros;

beforeEach(fn () => sembrarBase());

it('siembra cada parámetro con su valor inicial del documento', function (): void {
    $parametros = app(Parametros::class);

    expect($parametros->dias(TramitesParametro::PlazoFinTramiteDias))->toBe(365)
        ->and($parametros->dias(TramitesParametro::ReiterativoDiasHabiles))->toBe(5)
        ->and($parametros->lista(TramitesParametro::Alarma365DiasAviso))->toBe([90, 30])
        ->and($parametros->dinero(VentasParametro::SeniaUmbralPagoCompleto))->toBe(10_000_000)
        ->and($parametros->dias(PosventaParametro::GarantiaDiasMotorCaja))->toBe(30)
        ->and($parametros->booleano(VentasParametro::ReservaPausaSiEsperaHabilitacion))->toBeTrue();
});

it('un parámetro "a definir" avisa que falta cargarlo: nunca se inventa un número', function (): void {
    app(Parametros::class)->dias(VentasParametro::PrecioDiasDesactualizado);
})->throws(ParametroSinValorException::class);

it('cambiar el valor desde el panel lo toma la regla en la próxima lectura, con su historial', function (): void {
    actingAsWithPermissions(['parametros.editar']);
    $parametros = app(Parametros::class);
    expect($parametros->dias(TramitesParametro::ReiterativoDiasHabiles))->toBe(5);

    $this->putJson('/api/v1/parametros/tramites.reiterativo.dias_habiles', ['valor' => 7, 'motivo' => 'Acordado con el cliente'])
        ->assertOk()
        ->assertJsonPath('data.valor', 7);

    expect(app(Parametros::class)->dias(TramitesParametro::ReiterativoDiasHabiles))->toBe(7)
        ->and(ParametroHistorial::query()->latest('id')->first()?->only(['valor_anterior', 'valor_nuevo', 'motivo']))
        ->toBe(['valor_anterior' => 5, 'valor_nuevo' => 7, 'motivo' => 'Acordado con el cliente']);
});

it('rechaza un valor que no es del tipo del parámetro', function (): void {
    actingAsWithPermissions(['parametros.editar']);

    $this->putJson('/api/v1/parametros/tramites.reiterativo.dias_habiles', ['valor' => 'cinco'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.regla', 'valor_invalido');
});

it('cambiar parámetros exige su permiso', function (): void {
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/parametros')->assertForbidden();
    $this->putJson('/api/v1/parametros/tramites.reiterativo.dias_habiles', ['valor' => 9])->assertForbidden();
});

it('volver a sincronizar nunca pisa un valor que el cliente cambió', function (): void {
    Parametro::query()->where('clave', 'ventas.reserva.dias')->update(['valor' => json_encode(20)]);

    app(SincronizarParametros::class)->execute();

    expect(app(Parametros::class)->dias(VentasParametro::ReservaDias))->toBe(20);
});

it('el panel dice qué queda apagado mientras un valor no se define, y deja de decirlo al cargarlo', function (): void {
    actingAsWithPermissions(['parametros.editar']);
    $fila = fn (): array => collect($this->getJson('/api/v1/parametros')->assertOk()->json('data'))->firstWhere('clave', 'casos.reclamo_factura.dias');

    expect($fila())->toMatchArray([
        'valor' => null, 'sin_definir' => true, 'mientras_sin_definir' => 'El reclamo está apagado: el sistema no le reclama facturas a nadie.',
    ]);

    $this->putJson('/api/v1/parametros/casos.reclamo_factura.dias', ['valor' => 10])->assertOk();
    expect($fila())->toMatchArray(['valor' => 10, 'sin_definir' => false, 'mientras_sin_definir' => null]);
});
