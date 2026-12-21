<?php

declare(strict_types=1);

use App\Modules\Predio\Domain\Models\Recepcion;
use App\Modules\Predio\Domain\Models\Sector;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Tests\Modules\Tramites\Support\TramiteDeCasoFalso;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    TramiteDeCasoFalso::instalar();
    $this->travelTo(CarbonImmutable::parse('2026-12-21 23:30', 'America/Argentina/Buenos_Aires'));
    $this->receptor = actingAsRolInicial('Predio');
    $this->postJson('/api/v1/predio/recepciones', [
        'uuid' => Str::uuid7()->toString(), 'caso_uuid' => casoConId(1, rp: 99001, dominio: 'ZZ999ZZ')->uuid,
        'sector_uuid' => sectorDePrueba()->uuid, 'comentario' => 'Llegó sin batería',
    ])->assertCreated();
});

it('administración ve lo que entró en el día, quién lo recibió, dónde quedó y qué comentó', function (string $rol): void {
    actingAsRolInicial($rol);

    $this->getJson('/api/v1/predio/recepciones')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.vehiculo.rp', 99001)
        ->assertJsonPath('data.0.vehiculo.dominio', 'ZZ999ZZ')
        ->assertJsonPath('data.0.recibida_por', $this->receptor->name)
        ->assertJsonPath('data.0.ubicacion', 'La Loma · A-1')
        ->assertJsonPath('data.0.comentario', 'Llegó sin batería')
        ->assertJsonPath('data.0.falta_identificar', false)
        ->assertJsonPath('data.0.diferencias', 0);
})->with(['Administración', 'Supervisión y dirección']);

it('el día es el de acá: lo recibido a las 23:30 es de hoy, no de mañana', function (): void {
    actingAsRolInicial('Administración');

    expect(Recepcion::query()->sole()->recibida_at->utc()->toDateString())->toBe('2026-12-22');
    $this->getJson('/api/v1/predio/recepciones?dia=2026-12-21')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/predio/recepciones?dia=2026-12-22')->assertOk()->assertJsonCount(0, 'data');
});

it('la lista del día no es del receptor ni del vendedor', function (string $rol): void {
    actingAsRolInicial($rol);

    $this->getJson('/api/v1/predio/recepciones')->assertForbidden();
})->with(['Predio', 'Vendedor']);

it('dice si el vehículo lleva pintado el RP o la patente, según su documentación', function (string $tipo, string $marca): void {
    casoConId(2, rp: 99002, dominio: 'ZZ998ZZ', tipoCaso: $tipo);

    $this->getJson('/api/v1/predio/vehiculos?buscar=99002')->assertOk()->assertJsonPath('data.0.marca_fisica', $marca);
})->with(['04D' => ['baja_04d', 'rp'], 'IPV' => ['ipv', 'rp'], '04C' => ['baja_04c', 'patente'], '04CAM' => ['baja_04cam', 'patente']]);

it('los que siguen por identificar se ven todos juntos, sin importar qué día llegaron', function (): void {
    $this->postJson('/api/v1/predio/vehiculos-por-identificar', [
        'uuid' => Str::uuid7()->toString(), 'dominio' => 'ZZ777ZZ', 'sector_uuid' => Sector::query()->sole()->uuid,
    ])->assertCreated();
    $this->travel(5)->days();
    actingAsRolInicial('Supervisión y dirección');

    $this->getJson('/api/v1/predio/recepciones?sin_identificar=1')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.vehiculo.dominio', 'ZZ777ZZ')->assertJsonPath('data.0.falta_identificar', true);
});

it('al abrir un sector se ve qué vehículos hay parados ahí, solo para quien planifica', function (): void {
    $sector = Sector::query()->sole();
    actingAsRolInicial('Supervisión y dirección');

    $this->getJson("/api/v1/predio/sectores/{$sector->uuid}/vehiculos")->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rp', 99001)->assertJsonPath('data.0.dominio', 'ZZ999ZZ');
    $this->getJson('/api/v1/predio/vehiculos?buscar=99001')->assertOk()->assertJsonPath('data.0.ubicacion', 'La Loma · A-1');

    actingAsRolInicial('Predio');
    $this->getJson("/api/v1/predio/sectores/{$sector->uuid}/vehiculos")->assertForbidden();
});
