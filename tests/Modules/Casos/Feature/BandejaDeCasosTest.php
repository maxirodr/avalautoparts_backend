<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\RegistrarCasoPorIdentificar;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Events\HitoRegistrado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
});

it('muestra primero el que está por identificar, con los 08 en la misma lista y sin los anulados', function (): void {
    $baja = casoDePrueba();
    $caso08 = casoDePrueba(TipoCaso::Formulario08, 'ZZ888ZZ');
    $anulado = casoDePrueba(dominio: 'ZZ777ZZ');
    DB::table('casos')->where('id', $anulado->id)->update(['estado' => 'anulado', 'anulado_at' => now(), 'anulado_motivo' => 'Se cayó']);
    $sinCaso = (string) Str::uuid();
    app(RegistrarCasoPorIdentificar::class)->registrar($sinCaso, null, null, null);
    actingAsRolInicial('Administración');

    expect($this->getJson('/api/v1/casos')->assertOk()->json('data.*.uuid'))->toBe([$sinCaso, $caso08->uuid, $baja->uuid])
        ->and($this->getJson('/api/v1/casos?estado[]=anulado')->json('data.*.uuid'))->toBe([$anulado->uuid]);
    $this->getJson('/api/v1/casos/resumen')->assertOk()
        ->assertJsonPath('data.estados', ['activo' => 2, 'anulado' => 1, 'por_identificar' => 1]);
});

it('cada movimiento queda con su fecha y se filtra por él', function (): void {
    Event::fake([HitoRegistrado::class]);
    $caso = casoDePrueba();
    casoDePrueba(dominio: 'ZZ888ZZ');
    actingAsRolInicial('Administración');

    $this->postJson("/api/v1/casos/{$caso->uuid}/movimientos", ['tipo' => 'retiro', 'fecha' => '2026-12-01T09:00:00-03:00'])->assertCreated()
        ->assertJsonPath('data.movimientos.0.tipo.valor', 'retiro')
        ->assertJsonPath('data.movimientos.0.fecha', '2026-12-01T12:00:00+00:00');

    // Uno anterior cargado después no pisa el último movimiento.
    $this->postJson("/api/v1/casos/{$caso->uuid}/movimientos", ['tipo' => 'documentacion_recibida', 'fecha' => '2026-11-20'])->assertCreated();

    expect($this->getJson('/api/v1/casos?movimiento[]=retiro')->json('data.*.uuid'))->toBe([$caso->uuid])
        ->and($this->getJson('/api/v1/casos/resumen')->json('data.movimientos'))->toBe(['retiro' => 1]);
    Event::assertDispatchedTimes(HitoRegistrado::class, 2);
});

it('no se registra a mano lo que registra el sistema, ni en el futuro, ni sobre un caso anulado', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');
    $url = "/api/v1/casos/{$caso->uuid}/movimientos";

    $this->postJson($url, ['tipo' => 'pago'])->assertUnprocessable()->assertJsonPath('errors.regla', 'hito_automatico');
    $this->postJson($url, ['tipo' => 'retiro', 'fecha' => now()->addDays(2)->toDateString()])->assertUnprocessable()->assertJsonStructure(['errors' => ['fecha']]);
    DB::table('casos')->where('id', $caso->id)->update(['estado' => 'anulado', 'anulado_at' => now(), 'anulado_motivo' => 'Se cayó']);
    $this->postJson($url, ['tipo' => 'retiro'])->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_cerrado');
});

it('busca por RP, dominio como lo escriban y siniestro, sin que un comodín traiga todo', function (): void {
    $caso = casoDePrueba();
    casoDePrueba(dominio: 'ZZ888ZZ');
    actingAsRolInicial('Administración');
    $buscar = fn (string $q): array => $this->getJson('/api/v1/casos?buscar='.urlencode($q))->assertOk()->json('data.*.uuid');

    expect($buscar((string) RP_DE_PRUEBA))->toBe([$caso->uuid])
        ->and($buscar('zz-999'))->toBe([$caso->uuid])
        ->and($buscar('SIN-E2E'))->toHaveCount(2)
        ->and($buscar('%'))->toBe([]);
});

it('quien no puede ver el costo no recibe el estado de pago ni filtra por él', function (): void {
    casoDePrueba();
    actingAsWithPermissions(['casos.ver']);

    expect($this->getJson('/api/v1/casos')->assertOk()->json('data.0'))->not->toHaveKey('estado_pago');
    $this->getJson('/api/v1/casos?estado_pago[]=se_adeuda')->assertUnprocessable();

    actingAsWithPermissions(['casos.ver', 'casos.ver_costos']);
    $this->getJson('/api/v1/casos?estado_pago[]=se_adeuda')->assertOk()->assertJsonPath('data.0.estado_pago.valor', 'se_adeuda');
});

it('sin sesión o sin permiso no hay bandeja', function (): void {
    $this->getJson('/api/v1/casos')->assertUnauthorized();
    actingAsWithPermissions([]);
    $this->getJson('/api/v1/casos')->assertForbidden();
});

it('la bandeja hace las mismas consultas con dos casos que con doce', function (): void {
    actingAsRolInicial('Administración');
    $compania = companiaDePrueba();
    $contar = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/v1/casos')->assertOk();

        return count(DB::getQueryLog());
    };

    foreach (range(1, 2) as $_) {
        casoDePrueba(compania: $compania);
    }
    $contar(); // la primera carga las palabras y los permisos en caché
    $conDos = $contar();
    foreach (range(1, 10) as $_) {
        casoDePrueba(compania: $compania);
    }

    expect($contar())->toBe($conDos);
});

it('muestra en qué está el trámite y dónde está cada vehículo, sin una consulta por renglón', function (): void {
    $enPredio = casoDePrueba();
    $viajando = casoDePrueba(dominio: 'ZZ888ZZ');
    $sector = sectorDePrueba(numero: 2);
    ubicarVehiculo($enPredio->id, $sector);
    ubicarVehiculo($viajando->id, $sector);
    [$origen, $destino] = DB::table('ubicaciones')->orderBy('id')->limit(2)->pluck('uuid')->all();
    actingAsRolInicial('Administración');
    $traslado = $this->postJson("/api/v1/casos/{$viajando->uuid}/traslados", ['origen' => $origen, 'destino' => $destino, 'grua_propia' => true])->assertCreated();
    $this->postJson('/api/v1/casos/tramos/'.$traslado->json('data.tramos.0.uuid').'/salida')->assertSuccessful();

    $casos = collect($this->getJson('/api/v1/casos')->assertOk()->json('data'))->keyBy('uuid');
    expect($casos[$enPredio->uuid]['donde'])->toBe('La Loma · A-2')
        ->and($casos[$enPredio->uuid]['tramite'])->toBe(['valor' => 'rojo', 'etiqueta' => 'Sin enviar', 'color' => 'rojo'])
        ->and($casos[$viajando->uuid]['donde'])->toBe('Viajando');
    $this->getJson("/api/v1/casos/{$enPredio->uuid}")->assertJsonPath('data.donde', 'La Loma · A-2')->assertJsonPath('data.tramite.valor', 'rojo');

    $consultas = function (): int {
        DB::flushQueryLog();
        $this->getJson('/api/v1/casos')->assertOk();

        return count(DB::getQueryLog());
    };
    DB::enableQueryLog();
    $conDos = $consultas();
    casoDePrueba(dominio: 'ZZ777ZZ');
    casoDePrueba(dominio: 'ZZ666ZZ');
    expect($consultas())->toBe($conDos);
});

it('se filtra y se cuenta por predio y por compañía, y se busca por el nombre de la compañía', function (): void {
    $compania = companiaDePrueba('Cooperativa Ficticia');
    $caso = casoDePrueba(compania: $compania);
    casoDePrueba(dominio: 'ZZ888ZZ');
    $sector = sectorDePrueba(numero: 1);
    ubicarVehiculo($caso->id, $sector);
    $predio = $sector->zona->ubicacion;
    actingAsRolInicial('Administración');

    $resumen = $this->getJson('/api/v1/casos/resumen')->assertOk()->json('data');
    expect($resumen['companias'])->toBe([['uuid' => $compania->uuid, 'razon_social' => 'Cooperativa Ficticia', 'total' => 1]])
        ->and(collect($resumen['ubicaciones'])->pluck('total', 'uuid')->filter()->all())->toBe([$predio->uuid => 1]);

    foreach (["ubicacion={$predio->uuid}", 'buscar=cooperativa'] as $filtro) {
        expect($this->getJson("/api/v1/casos?{$filtro}")->json('data.*.uuid'))->toBe([$caso->uuid]);
    }
    $otro = DB::table('ubicaciones')->where('uuid', '!=', $predio->uuid)->value('uuid');
    expect($this->getJson("/api/v1/casos?ubicacion={$otro}")->json('data'))->toBe([]);

    actingAsRolInicial('Vendedor');
    $this->getJson('/api/v1/predio/ubicaciones')->assertForbidden();
});
