<?php

declare(strict_types=1);

use Illuminate\Support\Str;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->sector = sectorDePrueba();
    $this->caso = casoConId(1, rp: 99001);
    ubicarVehiculo(1, $this->sector);
    $this->lecturas = [
        '/api/v1/predio/ocupacion',
        '/api/v1/predio/lugares-libres',
        '/api/v1/predio/ubicaciones',
        '/api/v1/predio/ubicaciones/'.ubicacion('La Loma')->uuid.'/zonas',
        "/api/v1/predio/sectores/{$this->sector->uuid}/vehiculos",
        '/api/v1/predio/vehiculos?buscar=99001',
        '/api/v1/predio/vehiculos-esperados',
        "/api/v1/predio/vehiculos/{$this->caso->uuid}/piezas",
        '/api/v1/predio/recepciones',
        '/api/v1/predio/recepciones?sin_identificar=1',
    ];
});

it('Solo lectura mira todo el predio y no cambia nada', function (): void {
    actingAsRolInicial('Solo lectura');

    foreach ($this->lecturas as $url) {
        $this->getJson($url)->assertOk();
    }
    $this->postJson('/api/v1/predio/ubicaciones', ['nombre' => 'Depósito Ficticio', 'tipo' => 'deposito_tercero', 'funciones' => ['guarda_autos']])->assertForbidden();
    $this->putJson("/api/v1/predio/sectores/{$this->sector->uuid}", ['numero' => 1, 'tope' => 9])->assertForbidden();
    $this->postJson('/api/v1/predio/recepciones', [
        'uuid' => Str::uuid7()->toString(), 'caso_uuid' => casoConId(2, rp: 99002, dominio: 'ZZ998ZZ')->uuid, 'sector_uuid' => $this->sector->uuid,
    ])->assertForbidden();
    $this->postJson("/api/v1/predio/vehiculos/{$this->caso->uuid}/ubicacion", ['uuid' => Str::uuid7()->toString(), 'sector_uuid' => $this->sector->uuid])
        ->assertForbidden();
});

it('la lista de lugares la lee quien elige uno; configurarlos es solo de Supervisión', function (string $rol): void {
    actingAsRolInicial($rol);

    $this->getJson('/api/v1/predio/ubicaciones')->assertOk();
    $this->getJson('/api/v1/predio/ubicaciones/'.ubicacion('La Loma')->uuid.'/zonas')->assertForbidden();
    $this->postJson('/api/v1/predio/ubicaciones', ['nombre' => 'Depósito Ficticio', 'tipo' => 'deposito_tercero', 'funciones' => ['guarda_autos']])->assertForbidden();
})->with(['Administración', 'Depósito y logística', 'Predio']);

it('quien no elige ni configura lugares no lee la lista', function (string $rol): void {
    actingAsRolInicial($rol);

    $this->getJson('/api/v1/predio/ubicaciones')->assertForbidden();
})->with(['Vendedor', 'Facturación', 'Buscador', 'Administrador']);

it('Supervisión sigue el trabajo del predio: busca el vehículo y abre las recepciones y las por identificar', function (): void {
    actingAsRolInicial('Supervisión y dirección');

    $this->getJson('/api/v1/predio/vehiculos?buscar=99001')->assertOk()->assertJsonPath('data.0.rp', 99001);
    $this->getJson('/api/v1/predio/recepciones')->assertOk();
    $this->getJson('/api/v1/predio/recepciones?sin_identificar=1')->assertOk();
});

it('Depósito no recibe: la recepción es del receptor', function (): void {
    actingAsRolInicial('Depósito y logística');

    $this->getJson('/api/v1/predio/vehiculos-esperados')->assertForbidden();
    $this->getJson("/api/v1/predio/vehiculos/{$this->caso->uuid}/piezas")->assertForbidden();
    $this->postJson('/api/v1/predio/recepciones', [
        'uuid' => Str::uuid7()->toString(), 'caso_uuid' => casoConId(2, rp: 99002, dominio: 'ZZ998ZZ')->uuid, 'sector_uuid' => $this->sector->uuid,
    ])->assertForbidden();
});
