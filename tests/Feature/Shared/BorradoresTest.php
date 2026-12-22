<?php

declare(strict_types=1);

beforeEach(fn () => sembrarBase());

it('guarda el borrador de la persona y lo retoma desde lo último guardado', function (): void {
    actingAsRolInicial('Administración');

    $this->putJson('/api/v1/borradores/alta_caso/nuevo', ['payload' => ['dominio' => 'ZZ001ZZ'], 'version' => 0])
        ->assertOk()->assertJsonPath('data.version', 1);
    $this->putJson('/api/v1/borradores/alta_caso/nuevo', ['payload' => ['dominio' => 'ZZ001ZZ', 'marca' => 'Prueba'], 'version' => 1])
        ->assertOk()->assertJsonPath('data.version', 2);

    $this->getJson('/api/v1/borradores/alta_caso/nuevo')
        ->assertOk()
        ->assertJsonPath('data.payload.dominio', 'ZZ001ZZ')
        ->assertJsonPath('data.payload.marca', 'Prueba');
});

it('devuelve los campos vacíos tal como se guardaron', function (): void {
    actingAsRolInicial('Administración');
    $valores = ['dominio' => '', 'comentario' => 'a medio escribir ', 'vehiculo' => ['marca_id' => '', 'tiene_gnc' => false]];

    $this->putJson('/api/v1/borradores/alta_caso/nuevo', ['payload' => $valores, 'version' => 0])->assertOk();

    expect($this->getJson('/api/v1/borradores/alta_caso/nuevo')->json('data.payload'))->toEqual($valores);
});

it('si otra pestaña guardó antes, responde 409 con la versión vigente y no pisa nada', function (): void {
    actingAsRolInicial('Administración');
    $this->putJson('/api/v1/borradores/alta_caso/nuevo', ['payload' => ['a' => 1], 'version' => 0])->assertOk();

    $this->putJson('/api/v1/borradores/alta_caso/nuevo', ['payload' => ['a' => 'vieja'], 'version' => 0])
        ->assertStatus(409)
        ->assertJsonPath('errors.version', 1);

    $this->getJson('/api/v1/borradores/alta_caso/nuevo')->assertJsonPath('data.payload', ['a' => 1]);
});

it('una persona nunca ve ni borra el borrador de otra', function (): void {
    $duenia = actingAsRolInicial('Administración');
    $this->putJson('/api/v1/borradores/alta_caso/nuevo', ['payload' => ['a' => 1], 'version' => 0])->assertOk();

    actingAsRolInicial('Administración');
    $this->getJson('/api/v1/borradores/alta_caso/nuevo')->assertOk()->assertJsonPath('data', null);
    $this->getJson('/api/v1/borradores')->assertOk()->assertJsonCount(0, 'data');
    $this->deleteJson('/api/v1/borradores/alta_caso/nuevo')->assertOk();

    $this->actingAs($duenia)->getJson('/api/v1/borradores/alta_caso/nuevo')->assertJsonPath('data.payload', ['a' => 1]);
});

it('descarta el borrador al confirmar la carga', function (): void {
    actingAsRolInicial('Administración');
    $this->putJson('/api/v1/borradores/alta_caso/nuevo', ['payload' => ['a' => 1], 'version' => 0]);

    $this->deleteJson('/api/v1/borradores/alta_caso/nuevo')->assertOk();

    $this->getJson('/api/v1/borradores/alta_caso/nuevo')->assertJsonPath('data', null);
});

it('sin sesión no hay borradores', function (): void {
    $this->getJson('/api/v1/borradores')->assertUnauthorized();
});

it('solo guarda y descarta el borrador quien puede hacer esa carga', function (string $rol, string $tipo, int $estado): void {
    actingAsRolInicial($rol);

    $this->putJson("/api/v1/borradores/{$tipo}/nuevo", ['payload' => ['a' => 1], 'version' => 0])->assertStatus($estado);
    $this->getJson("/api/v1/borradores?tipo={$tipo}")->assertOk()->assertJsonCount($estado === 200 ? 1 : 0, 'data');
    $this->deleteJson("/api/v1/borradores/{$tipo}/nuevo")->assertStatus($estado);
})->with([
    ['Administración', 'alta_caso', 200],
    ['Predio', 'alta_caso', 403],
    ['Predio', 'recepcion', 200],
    ['Administración', 'recepcion', 403],
    ['Administración', 'tipo_sin_declarar', 403],
    ['Administrador', 'alta_caso', 403],
    ['Supervisión y dirección', 'recepcion', 403],
]);
