<?php

declare(strict_types=1);

use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\PiezaCatalogoData;
use App\Modules\Tramites\Contracts\TipoVehiculo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;

it('para cada vehículo propone solo las piezas activas que le corresponden', function (): void {
    $deTodos = PiezaCatalogo::factory()->create(['codigo_oficial' => '9001']);
    $deCamion = PiezaCatalogo::factory()->soloCamion()->create(['codigo_oficial' => '9002']);
    PiezaCatalogo::factory()->inactiva()->create(['codigo_oficial' => '9003']);

    $catalogo = app(CatalogoPiezas::class);
    $ids = fn (TipoVehiculo $tipo): array => array_map(fn (PiezaCatalogoData $p): int => $p->id, $catalogo->paraTipoVehiculo($tipo));

    expect($ids(TipoVehiculo::Auto))->toBe([$deTodos->id])
        ->and($ids(TipoVehiculo::Camioneta))->toBe([$deTodos->id])
        ->and($ids(TipoVehiculo::Camion))->toBe([$deTodos->id, $deCamion->id]);
});

it('una pieza desactivada se sigue leyendo por id, con su condición de entrega', function (): void {
    $pieza = PiezaCatalogo::factory()->inactiva()->create(['descripcion' => 'CAPOT (SIN LA TRABA)', 'condicion_entrega' => 'SIN LA TRABA']);

    $catalogo = app(CatalogoPiezas::class);

    expect($catalogo->porId($pieza->id)?->descripcion)->toBe('CAPOT (SIN LA TRABA)')
        ->and($catalogo->porId($pieza->id)?->activo)->toBeFalse()
        ->and($catalogo->condicionDeEntrega($pieza->id))->toBe('SIN LA TRABA')
        ->and($catalogo->porId(999999))->toBeNull();
});

it('en el alta del caso se eligen las piezas que le corresponden a ese tipo de vehículo', function (): void {
    sembrarBase();
    PiezaCatalogo::query()->update(['activo' => false]);
    PiezaCatalogo::factory()->soloCamion()->create(['codigo_oficial' => '9002']);
    $pieza = PiezaCatalogo::factory()->create(['codigo_oficial' => '9001']);
    actingAsRolInicial('Administración');

    $this->getJson('/api/v1/tramites/piezas-que-se-piden?tipo_vehiculo=auto')->assertOk()
        ->assertJsonPath('data', [['pieza_uuid' => $pieza->uuid, 'codigo' => '9001', 'descripcion' => $pieza->descripcion]]);
    $this->getJson('/api/v1/tramites/piezas-que-se-piden')->assertUnprocessable();

    actingAsRolInicial('Vendedor');
    $this->getJson('/api/v1/tramites/piezas-que-se-piden?tipo_vehiculo=auto')->assertForbidden();
});
