<?php

declare(strict_types=1);

use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Domain\Models\Zona;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
});

it('Supervisión y dirección arma el predio: zona, sectores y ubicación provisoria, cada uno con su tope', function (): void {
    actingAsRolInicial('Supervisión y dirección');
    $loma = ubicacion('La Loma');

    $zona = $this->postJson("/api/v1/predio/ubicaciones/{$loma->uuid}/zonas", ['letra' => 'c', 'tope' => 30])
        ->assertCreated()->assertJsonPath('data.letra', 'C')->assertJsonPath('data.tope', 30)->json('data.uuid');
    $this->postJson("/api/v1/predio/zonas/{$zona}/sectores", ['numero' => 3, 'tope' => 8])->assertCreated();
    $this->postJson("/api/v1/predio/zonas/{$zona}/sectores", ['es_provisorio' => true, 'nombre' => 'Descarga'])
        ->assertCreated()->assertJsonPath('data.tope', null);

    $this->getJson("/api/v1/predio/ubicaciones/{$loma->uuid}/zonas")->assertOk()
        ->assertJsonPath('data.0.sectores.0.nombre', 'Descarga')
        ->assertJsonPath('data.0.sectores.1.numero', 3);
});

it('Supervisión y dirección edita el tope de un sector; bajarlo de lo ocupado solo impide ubicar más', function (): void {
    actingAsRolInicial('Supervisión y dirección');
    $sector = sectorDePrueba(tope: 3);
    ubicarVehiculo(1, $sector);
    ubicarVehiculo(2, $sector);

    $this->putJson("/api/v1/predio/sectores/{$sector->uuid}", ['numero' => 1, 'tope' => 1])->assertOk()->assertJsonPath('data.tope', 1);

    $this->getJson('/api/v1/predio/ocupacion')->assertOk()
        ->assertJsonPath('data.predios.0.zonas.0.sectores.0.ocupados', 2)
        ->assertJsonPath('data.predios.0.zonas.0.sectores.0.libres', 0);
});

it('sin tope indicado, arranca con el valor inicial configurado; si falta configurarlo, lo dice', function (): void {
    actingAsWithPermissions(['predio.configurar', 'parametros.editar']);
    $url = '/api/v1/predio/ubicaciones/'.ubicacion('Garrafas')->uuid.'/zonas';

    $this->postJson($url, ['letra' => 'A'])->assertUnprocessable()->assertJsonPath('errors.regla', 'parametro_sin_valor');
    $this->putJson('/api/v1/parametros/predio.zona.tope_inicial', ['valor' => 25])->assertOk();
    $this->postJson($url, ['letra' => 'A'])->assertCreated()->assertJsonPath('data.tope', 25);
});

it('no repite la letra en el mismo predio, y sí en otro', function (): void {
    actingAsRolInicial('Supervisión y dirección');
    sectorDePrueba(letra: 'A');

    $this->postJson('/api/v1/predio/ubicaciones/'.ubicacion('La Loma')->uuid.'/zonas', ['letra' => 'a', 'tope' => 5])
        ->assertUnprocessable()->assertJsonStructure(['errors' => ['letra']]);
    $this->postJson('/api/v1/predio/ubicaciones/'.ubicacion('Ruta')->uuid.'/zonas', ['letra' => 'a', 'tope' => 5])->assertCreated();
});

it('las funciones de cada ubicación se editan y un depósito de terceros es una ubicación más', function (): void {
    actingAsRolInicial('Supervisión y dirección');
    $loma = ubicacion('La Loma');
    $datos = ['nombre' => 'La Loma', 'tipo' => 'propia'];

    $this->putJson("/api/v1/predio/ubicaciones/{$loma->uuid}", $datos + ['funciones' => ['guarda_autos', 'vende']])->assertOk();
    $this->putJson("/api/v1/predio/ubicaciones/{$loma->uuid}", $datos + ['funciones' => ['guarda_autos', 'desarma_exterior']])
        ->assertOk()->assertJsonPath('data.funciones', ['desarma_exterior', 'guarda_autos']);
    $this->postJson('/api/v1/predio/ubicaciones', ['nombre' => 'Depósito Ficticio', 'tipo' => 'deposito_tercero', 'funciones' => ['guarda_autos']])->assertCreated();

    $ubicaciones = app(Ubicaciones::class);
    $nombres = fn (array $lista): array => array_map(fn ($u): string => $u->nombre, $lista);
    expect($ubicaciones->conFuncion(FuncionUbicacion::Vende))->toBe([])
        ->and($nombres($ubicaciones->conFuncion(FuncionUbicacion::GuardaAutos)))->toBe(['La Loma', 'Depósito Ficticio'])
        ->and($nombres($ubicaciones->propiasActivas()))->not->toContain('Depósito Ficticio');
});

it('el celular ve solo los lugares libres de cada sector', function (string $rol): void {
    $sector = sectorDePrueba(tope: 2);
    ubicarVehiculo(1, $sector);
    actingAsRolInicial($rol);

    $respuesta = $this->getJson('/api/v1/predio/lugares-libres')->assertOk();

    expect($respuesta->json('data.0.sectores.0'))->toBe([
        'uuid' => $sector->uuid, 'etiqueta' => 'A-1', 'es_provisorio' => false, 'libres' => 1, 'lleno' => false,
    ])->and(array_keys($respuesta->json('data.0')))->toBe(['uuid', 'nombre', 'sectores']);
})->with(['Predio', 'Depósito y logística']);

it('con la zona llena, ningún sector común de esa zona se ofrece', function (): void {
    $uno = sectorDePrueba(numero: 1, tope: 5, topeZona: 1);
    sectorDePrueba(numero: 2, tope: 5);
    ubicarVehiculo(1, $uno);
    actingAsRolInicial('Predio');

    expect($this->getJson('/api/v1/predio/lugares-libres')->json('data.0.sectores.*.lleno'))->toBe([true, true]);
});

it('la computadora ve cada predio y el resumen de todos juntos', function (): void {
    ubicarVehiculo(1, sectorDePrueba(tope: 2, topeZona: 2));
    ubicarVehiculo(2, sectorDePrueba(tope: 6, topeZona: 6, predio: 'Garrafas'));
    actingAsRolInicial('Supervisión y dirección');

    $this->getJson('/api/v1/predio/ocupacion')->assertOk()
        ->assertJsonPath('data.resumen.tope', 8)
        ->assertJsonPath('data.resumen.ocupados', 2)
        ->assertJsonPath('data.resumen.libres', 6)
        ->assertJsonPath('data.resumen.porcentaje_ocupado', 25)
        ->assertJsonCount(2, 'data.predios');
});

it('desactivar una zona con vehículos adentro no los esconde, pero ya no se puede elegir', function (): void {
    $sector = sectorDePrueba();
    ubicarVehiculo(1, $sector);
    Zona::query()->whereKey($sector->zona_id)->update(['activo' => false]);
    actingAsRolInicial('Supervisión y dirección');

    $this->getJson('/api/v1/predio/ocupacion')->assertOk()
        ->assertJsonPath('data.resumen.ocupados', 1)
        ->assertJsonPath('data.predios.0.zonas.0.sectores.0.lleno', true);
});

it('el receptor no configura el predio ni ve la planificación', function (): void {
    actingAsRolInicial('Predio');
    $sector = sectorDePrueba();

    $this->putJson("/api/v1/predio/sectores/{$sector->uuid}", ['numero' => 1, 'tope' => 99])->assertForbidden();
    $this->postJson('/api/v1/predio/ubicaciones', ['nombre' => 'X', 'tipo' => 'propia', 'funciones' => []])->assertForbidden();
    $this->getJson('/api/v1/predio/ocupacion')->assertForbidden();
    expect($sector->fresh()?->tope)->toBe(2);
});

it('quien no trabaja con el predio no ve los lugares', function (): void {
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/predio/lugares-libres')->assertForbidden();
});
