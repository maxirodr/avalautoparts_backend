<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Models\Compania;

beforeEach(fn () => sembrarBase());

it('administración carga una compañía con sus correos y la elige de la lista', function (): void {
    actingAsRolInicial('Administración');

    $uuid = $this->postJson('/api/v1/casos/companias', [
        'razon_social' => 'Aseguradora Ficticia SA', 'cuit' => '20-00000002-8', 'emails' => ['Siniestros@E2E.test'], 'costo_04c' => 'sin_costo',
    ])->assertCreated()
        ->assertJsonPath('data.cuit', '20000000028')
        ->assertJsonPath('data.emails', ['siniestros@e2e.test'])
        ->assertJsonPath('data.costo_04c', 'sin_costo')
        ->json('data.uuid');

    $this->postJson("/api/v1/casos/companias/{$uuid}/tramitadores", ['nombre' => 'Tramitador Ficticio', 'email' => 't@e2e.test'])->assertCreated();

    $this->getJson('/api/v1/casos/companias?buscar=ficticia')->assertOk()
        ->assertJsonPath('data.0.uuid', $uuid)
        ->assertJsonPath('data.0.tramitadores.0.email', 't@e2e.test');
});

it('un CUIT que no cierra, repetido o un correo mal escrito no entra', function (): void {
    actingAsRolInicial('Administración');
    companiaDePrueba('Primera SA', ['cuit' => '20000000028']);

    $this->postJson('/api/v1/casos/companias', ['razon_social' => 'Otra SA', 'cuit' => '20-00000002-9'])->assertUnprocessable()->assertJsonStructure(['errors' => ['cuit']]);
    $this->postJson('/api/v1/casos/companias', ['razon_social' => 'Otra SA', 'cuit' => '20-00000002-8'])->assertUnprocessable()->assertJsonPath('errors.regla', 'compania_cuit_repetido');
    $this->postJson('/api/v1/casos/companias', ['razon_social' => 'Otra SA', 'emails' => ['no-es-correo']])->assertUnprocessable();

    expect(Compania::query()->count())->toBe(1);
});

it('un tramitador solo se edita desde su compañía', function (): void {
    actingAsRolInicial('Administración');
    $tramitador = tramitadorDePrueba(companiaDePrueba('Una SA'));
    $otra = companiaDePrueba('Otra SA');

    $this->putJson("/api/v1/casos/companias/{$otra->uuid}/tramitadores/{$tramitador->uuid}", ['nombre' => 'X', 'email' => 'x@e2e.test'])->assertNotFound();

    expect($tramitador->refresh()->nombre)->toBe('Tramitador Ficticio');
});

it('los transportes propios y de terceros se cargan y se editan', function (): void {
    actingAsRolInicial('Administración');

    $uuid = $this->postJson('/api/v1/casos/transportes', ['razon_social' => 'Grúa propia', 'propio' => true])->assertCreated()->json('data.uuid');
    $this->putJson("/api/v1/casos/transportes/{$uuid}", ['razon_social' => 'Grúa propia', 'propio' => true, 'activo' => false])->assertOk();

    $this->getJson('/api/v1/casos/transportes?solo_activos=1')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/casos/transportes')->assertOk()->assertJsonCount(1, 'data');
});

it('sin sesión no se ven, y sin el permiso no se modifican', function (): void {
    $this->getJson('/api/v1/casos/companias')->assertUnauthorized();

    actingAsWithPermissions(['casos.ver']);
    $this->getJson('/api/v1/casos/companias')->assertOk();
    $this->postJson('/api/v1/casos/companias', ['razon_social' => 'Otra SA'])->assertForbidden();
    $this->postJson('/api/v1/casos/transportes', ['razon_social' => 'Otra', 'propio' => false])->assertForbidden();

    expect(Compania::query()->count())->toBe(0);
});
