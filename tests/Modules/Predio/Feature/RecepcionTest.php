<?php

declare(strict_types=1);

use App\Modules\Predio\Domain\Models\Recepcion;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Modules\Tramites\Support\TramiteDeCasoFalso;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->tramite = TramiteDeCasoFalso::instalar();
    $this->caso = casoConId(1, rp: 99001, dominio: 'ZZ999ZZ', chasis: 'CHASISFICTICIO001');
    $this->sector = sectorDePrueba(tope: 1);
    $this->envio = fn (array $cambios = []): array => $cambios + [
        'uuid' => Str::uuid7()->toString(), 'caso_uuid' => $this->caso->uuid, 'sector_uuid' => $this->sector->uuid,
    ];
});

it('el receptor busca por patente, chasis o RP y ve el resumen, el RP y si está apto', function (string $texto): void {
    actingAsRolInicial('Predio');

    $this->getJson('/api/v1/predio/vehiculos?buscar='.urlencode($texto))->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rp', 99001)
        ->assertJsonPath('data.0.dominio', 'ZZ999ZZ')
        ->assertJsonPath('data.0.apto', true)
        ->assertJsonPath('data.0.motivo_no_apto', null)
        ->assertJsonPath('data.0.ubicacion', null);
})->with(['patente' => 'zz 999-zz', 'chasis' => 'CHASISFICTICIO001', 'RP' => '99001']);

it('un caso anulado no aparece en la búsqueda ni se puede recibir', function (): void {
    $anulado = casoConId(2, rp: 99002, dominio: 'ZZ998ZZ', estado: 'anulado');
    actingAsRolInicial('Predio');

    $this->getJson('/api/v1/predio/vehiculos?buscar=ZZ998ZZ')->assertOk()->assertJsonCount(0, 'data');
    $this->postJson('/api/v1/predio/recepciones', ($this->envio)(['caso_uuid' => $anulado->uuid]))
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_no_disponible');
});

it('el no apto se recibe y se ubica igual, con su motivo', function (): void {
    $this->tramite->noApto(1, 'El trámite espera la aprobación.');
    actingAsRolInicial('Predio');

    $this->postJson('/api/v1/predio/recepciones', ($this->envio)())->assertCreated()
        ->assertJsonPath('data.apto', false)
        ->assertJsonPath('data.motivo_no_apto', 'El trámite espera la aprobación.')
        ->assertJsonPath('data.ubicacion', 'La Loma · A-1');
});

it('un Caso Complicado y un 08 no están aptos para desarmar aunque el trámite esté bien', function (array $caso, string $motivo): void {
    casoConId(3, ...$caso, rp: 99003, dominio: 'ZZ997ZZ');
    actingAsRolInicial('Predio');

    $respuesta = $this->getJson('/api/v1/predio/vehiculos?buscar=ZZ997ZZ')->assertOk()->assertJsonPath('data.0.apto', false);
    expect($respuesta->json('data.0.motivo_no_apto'))->toContain($motivo);
})->with([
    'complicado' => [['complicado' => true], 'Caso Complicado'],
    '08' => [['tipoCaso' => 'formulario_08'], 'se vende entero'],
]);

it('el celular se guarda los que todavía no llegaron, con su veredicto y sus piezas', function (): void {
    $capot = PiezaCatalogo::factory()->create(['descripcion' => 'CAPOT DE PRUEBA']);
    pedirPieza(1, $capot->uuid);
    casoConId(2, rp: 99002, estado: 'anulado');
    casoConId(3, rp: 99003);
    ubicarVehiculo(3, $this->sector);
    actingAsRolInicial('Predio');

    $this->getJson('/api/v1/predio/vehiculos-esperados')->assertOk()
        ->assertJsonPath('data.*.rp', [99001])
        ->assertJsonPath('data.0.apto', true)
        ->assertJsonPath('data.0.piezas', [['uuid' => $capot->uuid, 'descripcion' => 'CAPOT DE PRUEBA', 'con_documentacion' => true]]);

    actingAsRolInicial('Vendedor');
    $this->getJson('/api/v1/predio/vehiculos-esperados')->assertForbidden();
});

it('puede dejarlo primero en la ubicación provisoria', function (): void {
    $descarga = sectorDePrueba(numero: null, tope: null, provisorio: true);
    actingAsRolInicial('Predio');

    $this->postJson('/api/v1/predio/recepciones', ($this->envio)(['sector_uuid' => $descarga->uuid]))->assertCreated();
    expect(UbicacionVehiculo::query()->vigentes()->where('caso_id', 1)->value('sector_id'))->toBe($descarga->id);
});

it('con el sector lleno no se recibe nada a medias', function (): void {
    ubicarVehiculo(50, $this->sector);
    actingAsRolInicial('Predio');

    $this->postJson('/api/v1/predio/recepciones', ($this->envio)())->assertUnprocessable()->assertJsonPath('errors.regla', 'sector_lleno');
    expect(Recepcion::query()->count())->toBe(0)
        ->and(UbicacionVehiculo::query()->where('caso_id', 1)->exists())->toBeFalse();
});

it('el reenvío sin señal no duplica: devuelve la misma recepción y no vuelve a publicarla', function (): void {
    Event::fake([VehiculoRecibido::class]);
    actingAsRolInicial('Predio');
    $envio = ($this->envio)();

    $this->postJson('/api/v1/predio/recepciones', $envio)->assertCreated();
    $this->postJson('/api/v1/predio/recepciones', $envio)->assertOk()->assertJsonPath('data.uuid', $envio['uuid']);

    expect(Recepcion::query()->count())->toBe(1)
        ->and(UbicacionVehiculo::query()->count())->toBe(1);
    Event::assertDispatchedTimes(VehiculoRecibido::class, 1);
});

it('un vehículo ya recibido, o que ya está en el predio, no se recibe dos veces', function (): void {
    $otro = casoConId(4, rp: 99004, dominio: 'ZZ996ZZ');
    $sector = sectorDePrueba(numero: 2, tope: 5);
    ubicarVehiculo(4, $sector);
    actingAsRolInicial('Predio');
    $this->postJson('/api/v1/predio/recepciones', ($this->envio)())->assertCreated();

    foreach ([$this->caso->uuid, $otro->uuid] as $casoUuid) {
        $this->postJson('/api/v1/predio/recepciones', ($this->envio)(['caso_uuid' => $casoUuid, 'sector_uuid' => $sector->uuid]))
            ->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_ya_recibido');
    }
});

it('guarda la hora en que se cargó sin señal, y nunca una hora futura', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 15:00:00', 'UTC'));
    $otro = casoConId(5, rp: 99005, dominio: 'ZZ995ZZ');
    $sector = sectorDePrueba(numero: 2, tope: 5);
    actingAsRolInicial('Predio');

    $this->postJson('/api/v1/predio/recepciones', ($this->envio)(['recibida_at' => '2026-12-21T09:30:00-03:00']))->assertCreated();
    $this->postJson('/api/v1/predio/recepciones', ($this->envio)([
        'caso_uuid' => $otro->uuid, 'sector_uuid' => $sector->uuid, 'recibida_at' => '2027-01-01T00:00:00Z',
    ]))->assertCreated();

    expect(Recepcion::query()->orderBy('id')->get()->map(fn (Recepcion $r): string => $r->recibida_at->format('Y-m-d H:i'))->all())
        ->toBe(['2026-12-21 12:30', '2026-12-21 15:00']);
});

it('quien no recibe vehículos no registra recepciones', function (string $rol, int $buscar): void {
    actingAsRolInicial($rol);

    $this->getJson('/api/v1/predio/vehiculos?buscar=ZZ999ZZ')->assertStatus($buscar);
    $this->postJson('/api/v1/predio/recepciones', ($this->envio)())->assertForbidden();
    expect(Recepcion::query()->count())->toBe(0);
})->with([
    'Vendedor' => ['Vendedor', 403],
    'Depósito y logística busca para mover, no recibe' => ['Depósito y logística', 200],
]);

it('recibir pide también el permiso de ubicar', function (): void {
    actingAsWithPermissions(['predio.recibir']);

    $this->postJson('/api/v1/predio/recepciones', ($this->envio)())->assertForbidden();
});

it('el receptor no ve datos económicos del caso', function (): void {
    actingAsRolInicial('Predio');

    expect(array_keys($this->getJson('/api/v1/predio/vehiculos?buscar=99001')->json('data.0')))->toBe([
        'uuid', 'rp', 'tipo_caso', 'dominio', 'marca', 'modelo', 'version', 'anio', 'numero_chasis', 'marca_fisica', 'apto', 'motivo_no_apto', 'en_predio', 'ubicacion', 'fotos', 'recepcion_uuid',
    ]);
});

it('quien organiza los movimientos lleva el vehículo a otro sector y queda quién y cuándo', function (string $rol): void {
    ubicarVehiculo(1, $this->sector);
    $destino = sectorDePrueba(numero: 2, tope: 1);
    $persona = actingAsRolInicial($rol);
    $envio = ['uuid' => Str::uuid7()->toString(), 'sector_uuid' => $destino->uuid];
    $url = "/api/v1/predio/vehiculos/{$this->caso->uuid}/ubicacion";

    $this->postJson($url, $envio)->assertOk()->assertJsonPath('data.ubicacion', 'La Loma · A-2');
    $this->postJson($url, $envio)->assertOk();

    $anterior = UbicacionVehiculo::query()->where('sector_id', $this->sector->id)->firstOrFail();
    $vigente = UbicacionVehiculo::query()->vigentes()->where('caso_id', 1)->sole();
    expect($anterior->retirado_por)->toBe($persona->id)
        ->and($anterior->retirado_at)->not->toBeNull()
        ->and($vigente->created_by)->toBe($persona->id)
        ->and(UbicacionVehiculo::query()->count())->toBe(2);
})->with(['Predio', 'Depósito y logística']);

it('no se cambia de lugar a un sector lleno ni un vehículo que no se recibió', function (): void {
    $lleno = sectorDePrueba(numero: 2, tope: 1);
    ubicarVehiculo(50, $lleno);
    actingAsRolInicial('Predio');
    $url = "/api/v1/predio/vehiculos/{$this->caso->uuid}/ubicacion";
    $envio = ['uuid' => Str::uuid7()->toString(), 'sector_uuid' => $lleno->uuid];

    $this->postJson($url, $envio)->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_sin_recibir');
    ubicarVehiculo(1, $this->sector);
    $this->postJson($url, $envio)->assertUnprocessable()->assertJsonPath('errors.regla', 'sector_lleno');
});

it('sin el permiso no se cambia la ubicación', function (): void {
    ubicarVehiculo(1, $this->sector);
    actingAsRolInicial('Vendedor');

    $this->postJson("/api/v1/predio/vehiculos/{$this->caso->uuid}/ubicacion", ['uuid' => Str::uuid7()->toString(), 'sector_uuid' => $this->sector->uuid])
        ->assertForbidden();
});

it('el resumen cuenta los recibidos en el día de la Argentina', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 01:00:00', 'UTC'));
    $otro = casoConId(6, rp: 99006, dominio: 'ZZ994ZZ');
    $sector = sectorDePrueba(numero: 2, tope: 5);
    actingAsWithPermissions(['predio.recibir', 'predio.ubicar', 'predio.planificar']);
    $this->postJson('/api/v1/predio/recepciones', ($this->envio)(['recibida_at' => '2026-12-21T10:00:00-03:00']))->assertCreated();
    $this->postJson('/api/v1/predio/recepciones', ($this->envio)([
        'caso_uuid' => $otro->uuid, 'sector_uuid' => $sector->uuid, 'recibida_at' => '2026-12-20T23:30:00-03:00',
    ]))->assertCreated();

    $this->getJson('/api/v1/predio/ocupacion')->assertOk()->assertJsonPath('data.resumen.recibidos_hoy', 1);
});
