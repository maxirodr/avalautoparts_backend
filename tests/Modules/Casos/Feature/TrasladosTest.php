<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\Transporte;
use App\Modules\Casos\Domain\Models\Traslado;
use App\Modules\Casos\Events\TramoIniciado;
use App\Modules\Casos\Events\TramoTerminado;
use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Modules\Predio\Events\VehiculoRecibido;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
});

/**
 * Los tres primeros lugares cargados: origen, intermedio y destino.
 *
 * @return array{string, string, string}
 */
function lugares(): array
{
    /** @var array{string, string, string} */
    return Ubicacion::query()->where('activo', true)->orderBy('id')->limit(3)->pluck('uuid')->all();
}

function transporteDePrueba(): Transporte
{
    return Transporte::query()->create(['razon_social' => 'Grúas Ficticias', 'propio' => false, 'emails' => [], 'activo' => true]);
}

/** @return array<string, mixed> */
function trasladoDePrueba(array $cambios = []): array
{
    [$origen, , $destino] = lugares();

    return array_replace(['origen' => $origen, 'destino' => $destino, 'grua_propia' => true, 'chofer' => 'Chofer E2E', 'costo' => 500000], $cambios);
}

/** @return array<string, mixed> */
function bateaDePrueba(array $casos, array $cambios = []): array
{
    return trasladoDePrueba(['grua_propia' => false, 'transporte' => transporteDePrueba()->uuid, 'costo' => 100000,
        'casos' => array_map(static fn (Caso $c): string => $c->uuid, $casos), ...$cambios]);
}

it('emite la orden de traslado con su número y todo lo que se imprime', function (string $rol): void {
    $caso = casoDePrueba();
    actingAsRolInicial($rol);

    $this->postJson("/api/v1/casos/{$caso->uuid}/traslados", trasladoDePrueba(['comentario' => 'Sin ruedas']))->assertCreated()
        ->assertJsonPath('data.numero_orden', 1)
        ->assertJsonPath('data.estado.valor', 'pedido')
        ->assertJsonPath('data.vehiculo.dominio', 'ZZ999ZZ')
        ->assertJsonPath('data.tramos.0.chofer', 'Chofer E2E')
        ->assertJsonPath('data.tramos.0.costo', 500000);
})->with(['Administración']);

it('va por tramos y en todo momento se sabe dónde está parado y desde cuándo', function (): void {
    Event::fake([TramoIniciado::class, TramoTerminado::class]);
    $caso = casoDePrueba();
    [$origen, $intermedio, $destino] = lugares();
    actingAsRolInicial('Administración');
    $traslado = $this->postJson("/api/v1/casos/{$caso->uuid}/traslados", trasladoDePrueba(['primera_parada' => $intermedio]))->json('data');
    $tramo = $traslado['tramos'][0]['uuid'];
    $posicion = fn (): ?array => $this->getJson("/api/v1/casos/{$caso->uuid}")->assertOk()->json('data.posicion');

    expect($posicion())->toMatchArray(['en_viaje' => false, 'ubicacion' => $origen]);

    $this->postJson("/api/v1/casos/tramos/{$tramo}/llegada")->assertUnprocessable()->assertJsonPath('errors.regla', 'tramo_sin_salida');
    $this->postJson("/api/v1/casos/tramos/{$tramo}/salida", ['fecha' => '2026-12-01T10:00:00-03:00'])->assertOk()->assertJsonPath('data.estado.valor', 'en_curso');
    expect($posicion())->toMatchArray(['en_viaje' => true, 'destino' => $intermedio])
        ->and($caso->refresh()->ultimo_hito)->toBe('traslado');

    $this->postJson("/api/v1/casos/tramos/{$tramo}/llegada", ['fecha' => '2026-12-02T10:00:00-03:00'])->assertOk()->assertJsonPath('data.estado.valor', 'en_curso');
    expect($posicion())->toBe(['en_viaje' => false, 'ubicacion' => $intermedio, 'origen' => null, 'destino' => null, 'desde' => '2026-12-02T13:00:00+00:00']);
    expect($this->getJson("/api/v1/casos/logistica/vehiculos?ubicacion={$intermedio}")->assertOk()->json('data.*.uuid'))->toBe([$caso->uuid]);

    $segundo = $this->postJson("/api/v1/casos/traslados/{$traslado['uuid']}/tramos", ['destino' => $destino, 'grua_propia' => true])->assertOk()->json('data.tramos.1');
    expect($segundo['origen'])->toBe($intermedio);
    $this->postJson("/api/v1/casos/tramos/{$segundo['uuid']}/salida")->assertOk();
    expect($this->getJson("/api/v1/casos/logistica/vehiculos?ubicacion={$intermedio}")->json('data'))->toBe([]);
    $this->postJson("/api/v1/casos/tramos/{$segundo['uuid']}/llegada")->assertOk()->assertJsonPath('data.estado.valor', 'completado');

    Event::assertDispatched(TramoIniciado::class, fn (TramoIniciado $e): bool => $e->casoId === $caso->id && $e->origenUbicacionUuid === $origen);
    Event::assertDispatchedTimes(TramoTerminado::class, 2);
});

it('un vehículo no tiene dos traslados a la vez, y el tercero lleva su transporte', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');
    $url = "/api/v1/casos/{$caso->uuid}/traslados";

    $this->postJson($url, trasladoDePrueba(['grua_propia' => false]))->assertUnprocessable()->assertJsonStructure(['errors' => ['transporte']]);
    $this->postJson($url, trasladoDePrueba())->assertCreated();
    $this->postJson($url, trasladoDePrueba())->assertUnprocessable()->assertJsonPath('errors.regla', 'traslado_abierto');
    expect(Traslado::query()->count())->toBe(1);
});

it('lo que no salió se puede cancelar; lo que salió, no', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');
    $url = "/api/v1/casos/{$caso->uuid}/traslados";
    $primero = $this->postJson($url, trasladoDePrueba())->json('data.tramos.0.uuid');

    $this->postJson("/api/v1/casos/tramos/{$primero}/cancelar")->assertOk()->assertJsonPath('data.estado.valor', 'cancelado');

    // La orden cancelada conserva su número.
    $segundo = $this->postJson($url, trasladoDePrueba())->assertCreated()->assertJsonPath('data.numero_orden', 2)->json('data.tramos.0.uuid');
    $this->postJson("/api/v1/casos/tramos/{$segundo}/salida")->assertOk();
    $this->postJson("/api/v1/casos/tramos/{$segundo}/cancelar")->assertUnprocessable()->assertJsonPath('errors.regla', 'traslado_en_curso');
});

it('la batea mueve varios vehículos en un solo viaje y reparte el costo sin perder centavos', function (string $rol): void {
    $casos = [casoDePrueba(), casoDePrueba(dominio: 'ZZ888ZZ'), casoDePrueba(dominio: 'ZZ777ZZ')];
    actingAsRolInicial($rol);

    $batea = $this->postJson('/api/v1/casos/bateas', bateaDePrueba($casos))->assertCreated()
        ->assertJsonPath('data.numero', 1)
        ->assertJsonPath('data.estado', 'armada')
        ->assertJsonPath('data.unidades.*.costo', [33334, 33333, 33333])
        ->assertJsonPath('data.unidades.*.dominio', ['ZZ999ZZ', 'ZZ888ZZ', 'ZZ777ZZ'])
        ->json('data');

    // Corregir el costo lo reparte de nuevo; el remito y el COT se anotan.
    $this->putJson("/api/v1/casos/bateas/{$batea['uuid']}", [
        'transporte' => $batea['transporte']['uuid'], 'grua_propia' => false, 'costo' => 200000, 'remito_talonario' => '0001-00000001', 'cot' => 'COT-E2E',
    ])->assertOk()->assertJsonPath('data.unidades.*.costo', [66668, 66666, 66666])->assertJsonPath('data.remito_talonario', '0001-00000001');

    $this->postJson("/api/v1/casos/bateas/{$batea['uuid']}/salida")->assertOk()->assertJsonPath('data.estado', 'en_viaje');
    $this->postJson("/api/v1/casos/bateas/{$batea['uuid']}/llegada")->assertOk()->assertJsonPath('data.estado', 'terminada');

    expect(DB::table('traslados')->where('estado', 'completado')->count())->toBe(3)
        ->and($this->getJson('/api/v1/casos/bateas')->json('data'))->toBe([])
        ->and($this->getJson('/api/v1/casos/bateas?todas=1')->json('data'))->toHaveCount(1);
})->with(['Administración']);

it('el que ya está en otro traslado no sube a la batea, y no queda nada a medias', function (): void {
    $libre = casoDePrueba();
    $viajando = casoDePrueba(dominio: 'ZZ888ZZ');
    actingAsRolInicial('Administración');
    $this->postJson("/api/v1/casos/{$viajando->uuid}/traslados", trasladoDePrueba())->assertCreated();

    $this->postJson('/api/v1/casos/bateas', bateaDePrueba([$libre, $viajando]))->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_en_otro_lugar');

    expect(DB::table('bateas')->count())->toBe(0)->and(Traslado::query()->count())->toBe(1);
});

it('la batea que no salió se cancela y libera los vehículos', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');
    $batea = $this->postJson('/api/v1/casos/bateas', bateaDePrueba([$caso]))->json('data.uuid');

    $this->postJson("/api/v1/casos/bateas/{$batea}/cancelar")->assertOk()->assertJsonPath('data.estado', 'cancelada');
    $this->postJson("/api/v1/casos/bateas/{$batea}/salida")->assertUnprocessable();
    $this->postJson("/api/v1/casos/{$caso->uuid}/traslados", trasladoDePrueba())->assertCreated();
});

it('depósito registra la salida y la llegada, pero emitir, corregir y anular es de administración', function (): void {
    $caso = casoDePrueba();
    $enBatea = casoDePrueba(dominio: 'ZZ888ZZ');
    actingAsRolInicial('Administración');
    $traslado = $this->postJson("/api/v1/casos/{$caso->uuid}/traslados", trasladoDePrueba())->assertCreated()->json('data');
    $tramo = $traslado['tramos'][0]['uuid'];
    $batea = $this->postJson('/api/v1/casos/bateas', bateaDePrueba([$enBatea]))->assertCreated()->json('data');

    actingAsRolInicial('Depósito y logística');
    $this->postJson("/api/v1/casos/{$caso->uuid}/traslados", trasladoDePrueba())->assertForbidden();
    $this->postJson("/api/v1/casos/traslados/{$traslado['uuid']}/tramos", ['destino' => lugares()[1]])->assertForbidden();
    $this->putJson("/api/v1/casos/tramos/{$tramo}", trasladoDePrueba())->assertForbidden();
    $this->postJson("/api/v1/casos/tramos/{$tramo}/cancelar")->assertForbidden();
    $this->postJson('/api/v1/casos/bateas', bateaDePrueba([casoDePrueba(dominio: 'ZZ777ZZ')]))->assertForbidden();
    $this->putJson("/api/v1/casos/bateas/{$batea['uuid']}", ['grua_propia' => true])->assertForbidden();
    $this->postJson("/api/v1/casos/bateas/{$batea['uuid']}/cancelar")->assertForbidden();
    $this->getJson('/api/v1/casos/transportes')->assertForbidden();

    $this->postJson("/api/v1/casos/tramos/{$tramo}/salida")->assertOk();
    $this->postJson("/api/v1/casos/tramos/{$tramo}/llegada")->assertOk();
    $this->postJson("/api/v1/casos/bateas/{$batea['uuid']}/salida")->assertOk()->assertJsonPath('data.estado', 'en_viaje');
    $this->postJson("/api/v1/casos/bateas/{$batea['uuid']}/llegada")->assertOk()->assertJsonPath('data.estado', 'terminada');
});

it('sin permiso no se traslada; supervisión mira los traslados sin el costo', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');
    $this->postJson("/api/v1/casos/{$caso->uuid}/traslados", trasladoDePrueba())->assertCreated();

    actingAsRolInicial('Supervisión y dirección');
    $tramo = $this->getJson('/api/v1/casos/traslados')->assertOk()->assertJsonCount(1, 'data')->json('data.0.tramos.0');
    $this->getJson("/api/v1/casos/traslados/{$this->getJson('/api/v1/casos/traslados')->json('data.0.uuid')}")->assertOk();
    $this->getJson('/api/v1/casos/bateas')->assertOk();
    $this->getJson('/api/v1/casos/logistica/vehiculos')->assertOk();
    expect($tramo)->not->toHaveKey('costo');
    $this->postJson("/api/v1/casos/tramos/{$tramo['uuid']}/salida")->assertForbidden();

    actingAsRolInicial('Predio');
    $this->getJson('/api/v1/casos/traslados')->assertForbidden();
    $this->postJson("/api/v1/casos/{$caso->uuid}/traslados", trasladoDePrueba())->assertForbidden();
});

it('cuando el predio lo recibe, termina el viaje y queda que llegó', function (): void {
    $casos = [casoDePrueba(), casoDePrueba(dominio: 'ZZ888ZZ')];
    actingAsRolInicial('Administración');
    $batea = $this->postJson('/api/v1/casos/bateas', bateaDePrueba($casos))->json('data.uuid');
    $this->postJson("/api/v1/casos/bateas/{$batea}/salida")->assertOk();
    $estado = fn (): string => $this->getJson("/api/v1/casos/bateas/{$batea}")->json('data.estado');

    event(new VehiculoRecibido($casos[0]->id, (string) Str::uuid(), false, null));
    expect($casos[0]->refresh()->ultimo_hito)->toBe('llegada')->and($estado())->toBe('en_viaje');

    event(new VehiculoRecibido($casos[1]->id, (string) Str::uuid(), false, null));
    expect($estado())->toBe('terminada')->and(Traslado::query()->where('estado', 'completado')->count())->toBe(2);
});

it('desde el alta se sabe dónde está, aunque todavía no viajó, y deja de estar ahí cuando sale', function (): void {
    [$origen, , $destino] = lugares();
    actingAsRolInicial('Administración');
    $parados = fn (string $lugar): array => $this->getJson("/api/v1/casos/logistica/vehiculos?ubicacion={$lugar}")->assertOk()->json('data.*.uuid');

    $caso = $this->postJson('/api/v1/casos', ['tipo_caso' => 'baja_04d', 'vehiculo' => ['dominio' => 'ZZ999ZZ'], 'ubicacion_inicial' => $origen])
        ->assertCreated()->assertJsonPath('data.ubicacion_inicial', $origen)
        ->assertJsonPath('data.posicion', ['en_viaje' => false, 'ubicacion' => $origen, 'origen' => null, 'destino' => null, 'desde' => null])
        ->json('data.uuid');
    expect($parados($origen))->toBe([$caso])->and($parados($destino))->toBe([]);

    $tramo = $this->postJson("/api/v1/casos/{$caso}/traslados", trasladoDePrueba())->assertCreated()->json('data.tramos.0.uuid');
    expect($parados($origen))->toBe([$caso]);
    $this->postJson("/api/v1/casos/tramos/{$tramo}/salida")->assertOk();
    expect($parados($origen))->toBe([]);

    $this->postJson('/api/v1/casos', ['tipo_caso' => 'baja_04d', 'vehiculo' => ['dominio' => 'ZZ888ZZ'], 'ubicacion_inicial' => (string) Str::uuid()])
        ->assertUnprocessable()->assertJsonStructure(['errors' => ['ubicacion_inicial']]);
    $this->postJson('/api/v1/casos', ['tipo_caso' => 'baja_04d', 'vehiculo' => ['dominio' => 'ZZ777ZZ']])
        ->assertCreated()->assertJsonPath('data.posicion', null);
});
