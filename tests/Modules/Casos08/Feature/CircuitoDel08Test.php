<?php

declare(strict_types=1);

use App\Modules\Casos\Application\Actions\RegisterCasoAction;
use App\Modules\Casos\Application\Data\FichaCasoData;
use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\Variante08;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\Provincia;
use App\Modules\Casos\Events\CasoVolvioALaBaja;
use App\Modules\Casos08\Contracts\Casos08Parametro;
use App\Modules\Casos08\Domain\Models\Caso08;
use App\Shared\Parametros\Parametros;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;

/*
| El circuito del 08 (§6.11). Todo con datos inventados.
*/

function caso08DePrueba(Variante08 $variante, string $dominio = 'ZZ999ZZ'): Caso
{
    $ficha = fichaDePrueba(TipoCaso::Formulario08, $dominio);

    $datos = new FichaCasoData(...[...get_object_vars($ficha), 'variante08' => $variante]);

    return app(RegisterCasoAction::class)->execute($datos, actorDePrueba());
}

/** @return array<string, mixed> */
function conComprobante(array $datos = []): array
{
    return ['fecha' => now()->toDateString(), 'comprobante' => archivoSubido('comprobante.pdf', "%PDF-1.4\n%fin"), ...$datos];
}

function cargarEn08(Caso $caso, string $ruta, array $datos = []): TestResponse
{
    return test()->post("/api/v1/casos08/{$caso->uuid}/{$ruta}", conComprobante($datos), ['Accept' => 'application/json']);
}

function datosDeEntrada(Caso $caso, array $datos): TestResponse
{
    return test()->putJson("/api/v1/casos08/{$caso->uuid}/datos", [
        'registro' => 'Registro Ficticio 1', 'provincia_id' => provinciaDePrueba(0), 'ente' => 'provincia', 'factura_determinada' => true, ...$datos,
    ]);
}

function provinciaDePrueba(int $orden): int
{
    return (int) Provincia::query()->orderBy('id')->skip($orden)->value('id');
}

function transferirA(Caso $caso, string $tipo, int $provincia, string $ente = 'provincia', array $datos = []): TestResponse
{
    return cargarEn08($caso, 'transferencias', ['tipo' => $tipo, 'registro' => 'Registro Ficticio 2', 'provincia_id' => provinciaDePrueba($provincia), 'ente' => $ente, ...$datos]);
}

function definirParametro(Casos08Parametro $parametro, mixed $valor): void
{
    DB::table('parametros')->where('clave', $parametro->value)->update(['valor' => json_encode($valor)]);
    app(Parametros::class)->olvidar();
}

/** Un recupero de robo ya a nombre de Aval, en la misma provincia. */
function aNombreDeAval(string $ente = 'provincia'): Caso
{
    $caso = caso08DePrueba(Variante08::RecuperoRobo);
    datosDeEntrada($caso, ['lleva_factura' => true])->assertOk();
    transferirA($caso, 'a_aval', 0, $ente)->assertOk();

    return $caso;
}

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
    $this->travelTo('2026-12-21 12:00:00');
});

it('abre el expediente con el alta y solo para los 08', function (): void {
    $caso = caso08DePrueba(Variante08::RecuperoRobo);
    casoDePrueba(dominio: 'ZZ888ZZ');

    expect(Caso08::query()->pluck('caso_id')->all())->toBe([$caso->id])
        ->and(app(CasoBloqueos::class)->seDesarma($caso->id))->toBeFalse();
});

it('el recupero de robo va siempre por el camino largo', function (): void {
    actingAsRolInicial('Administración');
    $caso = caso08DePrueba(Variante08::RecuperoRobo);

    $this->getJson("/api/v1/casos08/{$caso->uuid}")->assertOk()->assertJsonPath('data.camino.valor', 'largo')->assertJsonPath('data.caso.rp', RP_DE_PRUEBA);
    $this->getJson('/api/v1/casos08?pendiente=transferir_a_aval')->assertOk()->assertJsonPath('meta.total', 1);
});

it('el pago por diferencia entra sin determinar y administración lo resuelve', function (): void {
    actingAsRolInicial('Administración');
    $caso = caso08DePrueba(Variante08::PagoDiferencia);
    $this->getJson("/api/v1/casos08/{$caso->uuid}")->assertJsonPath('data.camino', null)->assertJsonPath('data.factura_determinada', false);

    datosDeEntrada($caso, ['deuda_patentes' => 1500000])->assertUnprocessable()->assertJsonStructure(['errors' => ['lleva_factura']]);
    datosDeEntrada($caso, ['lleva_factura' => true, 'deuda_patentes' => 1500000, 'deuda_multas' => 20000, 'tipo_gestion' => 'Gestión ficticia'])->assertOk()
        ->assertJsonPath('data.camino.valor', 'largo')->assertJsonPath('data.deuda_patentes', 1500000)->assertJsonPath('data.deuda_multas', 20000)
        ->assertJsonPath('data.tipo_gestion', 'Gestión ficticia')->assertJsonPath('data.factura_determinada', true)->assertJsonPath('data.lleva_factura', true);
});

it('si el vendedor no factura queda en espera; sin plazo cargado no vence', function (): void {
    actingAsRolInicial('Administración');
    $caso = caso08DePrueba(Variante08::PagoDiferencia);

    datosDeEntrada($caso, ['lleva_factura' => false])->assertOk()->assertJsonPath('data.camino.valor', 'espera')->assertJsonPath('data.espera_vence_el', null);
    $this->travelTo(now()->addYear());
    $this->artisan('casos08:vigilar')->assertSuccessful();
    expect(Caso08::query()->sole()->a_autofacturar)->toBeFalse();
});

it('vencida la espera queda para transferir y autofacturar, avisa una sola vez, y si igual se vende directo la marca se apaga', function (): void {
    definirParametro(Casos08Parametro::EsperaDias, 30);
    actingAsRolInicial('Administración');
    $caso = caso08DePrueba(Variante08::PagoDiferencia);
    datosDeEntrada($caso, ['lleva_factura' => false])->assertOk();

    $this->travelTo(now()->addDays(29));
    $this->artisan('casos08:vigilar')->assertSuccessful();
    expect(Caso08::query()->sole()->camino->value)->toBe('espera');

    $this->travelTo(now()->addDays(3));
    $this->artisan('casos08:vigilar')->assertSuccessful();
    $this->artisan('casos08:vigilar')->assertSuccessful();

    $this->getJson("/api/v1/casos08/{$caso->uuid}")->assertJsonPath('data.camino.valor', 'largo')->assertJsonPath('data.a_autofacturar', true);
    expect(DB::table('avisos')->where('tipo', 'casos08_espera_vencida')->count())->toBe(1);
    // La marca no frena la venta directa mientras no pasó a nombre de Aval, y se apaga al cerrar por el camino corto (DN-55).
    transferirA($caso, 'directa_comprador', 0, datos: ['comprador' => 'Persona Ficticia'])->assertOk()
        ->assertJsonPath('data.camino.valor', 'corto')->assertJsonPath('data.a_autofacturar', false);
});

it('camino corto: directo al comprador, con su trámite, y el caso se cierra', function (int $provincia, string $tramite): void {
    actingAsRolInicial('Administración');
    $caso = caso08DePrueba(Variante08::PagoDiferencia);
    datosDeEntrada($caso, ['lleva_factura' => false])->assertOk();

    transferirA($caso, 'directa_comprador', $provincia)->assertUnprocessable()->assertJsonStructure(['errors' => ['comprador']]);
    $ficha = transferirA($caso, 'directa_comprador', $provincia, datos: ['comprador' => 'Persona Ficticia'])->assertOk()
        ->assertJsonPath('data.camino.valor', 'corto')->assertJsonCount(1, 'data.tramites')
        ->assertJsonPath('data.tramites.0.tipo.valor', $tramite)->assertJsonPath('data.tramites.0.pendiente', true)->assertJsonPath('data.exencion', null);
    expect($caso->refresh()->estado)->toBe(CasoEstado::Activo);
    datosDeEntrada($caso, ['lleva_factura' => false, 'deuda_multas' => 500])->assertOk()->assertJsonPath('data.camino.valor', 'corto');
    datosDeEntrada($caso, ['lleva_factura' => true])->assertUnprocessable()->assertJsonPath('errors.regla', 'expediente_en_marcha');

    cargarEn08($caso, 'tramites/'.$ficha->json('data.tramites.0.uuid'), ['tipo' => $tramite, 'ente' => 'Ente Ficticio'])->assertOk();
    expect($caso->refresh()->estado)->toBe(CasoEstado::Historico);
    cargarEn08($caso, 'venta', ['comprador' => 'Otra Persona Ficticia'])->assertUnprocessable();
})->with(['misma jurisdicción' => [0, 'cambio'], 'otra jurisdicción' => [1, 'baja']]);

it('a la entrada propone cambio, o baja y alta si cambia de jurisdicción', function (int $provincia, array $tramites): void {
    actingAsRolInicial('Administración');
    $caso = caso08DePrueba(Variante08::RecuperoRobo);
    datosDeEntrada($caso, ['lleva_factura' => true])->assertOk();

    $ficha = transferirA($caso, 'a_aval', $provincia)->assertOk()->assertJsonPath('data.exencion.estado.valor', 'por_solicitar');
    expect(array_column(array_column($ficha->json('data.tramites'), 'tipo'), 'valor'))->toBe($tramites);
})->with([[0, ['cambio']], [1, ['baja', 'alta']]]);

it('cada transferencia va en su orden', function (): void {
    actingAsRolInicial('Administración');
    $caso = caso08DePrueba(Variante08::RecuperoRobo);
    datosDeEntrada($caso, ['lleva_factura' => true])->assertOk();

    transferirA($caso, 'directa_comprador', 0, datos: ['comprador' => 'Persona Ficticia'])->assertUnprocessable()->assertJsonPath('errors.regla', 'transferencia_no_corresponde');
    transferirA($caso, 'a_cliente', 0)->assertUnprocessable();
    transferirA($caso, 'a_aval', 0)->assertOk();
    transferirA($caso, 'a_aval', 0)->assertUnprocessable();
    transferirA($caso, 'a_cliente', 0)->assertUnprocessable();
});

it('ninguna fecha se guarda sin su comprobante', function (): void {
    actingAsRolInicial('Administración');
    $caso = aNombreDeAval();

    foreach (['venta' => ['comprador' => 'Persona Ficticia'], 'multas' => ['importe' => 100], 'compras' => ['tipo' => 'autofactura', 'numero' => '1'], 'denuncia' => []] as $ruta => $datos) {
        $this->postJson("/api/v1/casos08/{$caso->uuid}/{$ruta}", ['fecha' => now()->toDateString(), ...$datos])
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['comprobante']]);
    }
    cargarEn08($caso, 'multas', ['importe' => 100, 'comprobante' => archivoSubido('multa.pdf', 'esto es texto')])->assertUnprocessable();
});

it('a la salida es baja si se va a otra jurisdicción y cambio si se queda, y nada más', function (int $provincia, string $tramite): void {
    actingAsRolInicial('Administración');
    $caso = aNombreDeAval();
    cargarEn08($caso, 'venta', ['comprador' => 'Persona Ficticia'])->assertOk();

    $tramites = transferirA($caso, 'a_cliente', $provincia)->assertOk()->json('data.tramites');
    expect(array_map(static fn (array $t): string => $t['tipo']['valor'], $tramites))->toBe(['cambio', $tramite]);
})->with(['misma jurisdicción' => [0, 'cambio'], 'otra jurisdicción' => [1, 'baja']]);

it('el camino largo completo: compra, venta, transferencia del cliente y cierre', function (): void {
    actingAsRolInicial('Administración');
    $caso = aNombreDeAval();
    $url = cargarEn08($caso, 'compras', ['tipo' => 'autofactura', 'numero' => 'A-0001'])->assertOk()->json('data.compras.0.comprobante');
    $this->get($url)->assertOk();
    cargarEn08($caso, 'tenencias', ['tipo' => 'estadia'])->assertOk();
    cargarEn08($caso, 'venta', ['comprador' => 'Persona Ficticia'])->assertOk();
    $this->getJson('/api/v1/casos08?pendiente=transferir_al_cliente')->assertJsonPath('meta.total', 1);

    $ficha = transferirA($caso, 'a_cliente', 1)->assertOk()->assertJsonPath('data.tenencias.0.hasta', now()->toDateString());
    $this->getJson('/api/v1/casos08?pendiente=transferir_al_cliente')->assertJsonPath('meta.total', 0);
    $this->getJson('/api/v1/casos08?pendiente=tramite_impositivo')->assertJsonPath('meta.total', 1);
    expect($ficha->json('data.tramites.1.tipo.valor'))->toBe('baja');

    cargarEn08($caso, 'multas', ['importe' => 100])->assertUnprocessable()->assertJsonPath('errors.regla', 'no_esta_a_nombre_de_aval');

    foreach ($ficha->json('data.tramites') as $tramite) {
        cargarEn08($caso, 'tramites/'.$tramite['uuid'], ['tipo' => $tramite['tipo']['valor'], 'ente' => 'Ente Ficticio'])->assertOk();
    }
    expect($caso->refresh()->estado)->toBe(CasoEstado::Historico);
});

it('avisa las dos demoras pasado el plazo de cada una', function (): void {
    definirParametro(Casos08Parametro::DemoraAvalVentaDias, 10);
    definirParametro(Casos08Parametro::DemoraVentaTransferenciaDias, 5);
    actingAsRolInicial('Administración');
    $caso = aNombreDeAval();

    $this->travelTo(now()->addDays(11));
    $this->artisan('casos08:vigilar')->assertSuccessful();
    cargarEn08($caso, 'venta', ['comprador' => 'Persona Ficticia'])->assertOk();
    $this->travelTo(now()->addDays(6));
    $this->artisan('casos08:vigilar')->assertSuccessful();

    expect(DB::table('avisos')->whereIn('tipo', ['casos08_sin_vender', 'casos08_sin_transferir'])->orderBy('id')->pluck('tipo')->all())
        ->toBe(['casos08_sin_vender', 'casos08_sin_transferir']);
});

it('la exención se sigue paso a paso y avisa si el ente se pasa o la suma no cierra', function (): void {
    actingAsRolInicial('Administración');
    $caso = aNombreDeAval();
    $this->getJson('/api/v1/casos08?pendiente=solicitar_exencion')->assertJsonPath('meta.total', 1);

    cargarEn08($caso, 'exencion/pasos', ['paso' => 'resuelta'])->assertUnprocessable()->assertJsonPath('errors.regla', 'exencion_sin_presentar');
    cargarEn08($caso, 'exencion/pasos', ['paso' => 'presentada'])->assertUnprocessable()->assertJsonStructure(['errors' => ['numero_tramite']]);
    cargarEn08($caso, 'exencion/pasos', ['paso' => 'presentada', 'numero_tramite' => 'T-1', 'fecha_estimada' => now()->addDays(5)->toDateString()])->assertOk();
    $this->getJson('/api/v1/casos08?pendiente=exencion_sin_resolver')->assertJsonPath('meta.total', 1);

    controlarExencion($caso, [['cuota' => '2/2026', 'tipo' => 'media'], ['cuota' => '3/2026', 'tipo' => 'completa'], ['cuota' => '4/2026', 'tipo' => 'media']])
        ->assertOk()->assertJsonPath('data.exencion.suma_centesimas', 200)->assertJsonPath('data.exencion.cierra', false);

    $this->travelTo(now()->addDays(6));
    $this->artisan('casos08:vigilar')->assertSuccessful();
    expect(DB::table('avisos')->whereIn('tipo', ['casos08_exencion_demorada', 'casos08_exencion_no_cierra'])->count())->toBe(2);

    cargarEn08($caso, 'exencion/pasos', ['paso' => 'derivada_expediente', 'expediente' => 'EXP-1'])->assertOk();
    cargarEn08($caso, 'exencion/pasos', ['paso' => 'resuelta'])->assertOk()->assertJsonCount(3, 'data.exencion.pasos');
});

it('en la municipalidad no hay exención: entra directo al mantenimiento', function (): void {
    actingAsRolInicial('Administración');
    $caso = aNombreDeAval('municipio');

    $this->getJson("/api/v1/casos08/{$caso->uuid}")->assertJsonPath('data.exencion', null);
    $this->getJson('/api/v1/casos08?pendiente=mantenimiento')->assertJsonPath('meta.total', 1);
    cargarEn08($caso, 'exencion/pasos', ['paso' => 'presentada', 'numero_tramite' => 'T-1'])->assertUnprocessable()->assertJsonPath('errors.regla', 'sin_exencion');
});

it('con exención, el mantenimiento empieza cuando se agota', function (): void {
    actingAsRolInicial('Administración');
    aNombreDeAval();
    $this->getJson('/api/v1/casos08?pendiente=mantenimiento')->assertJsonPath('meta.total', 0);
    $this->travelTo(now()->addDays(91));
    $this->getJson('/api/v1/casos08?pendiente=mantenimiento')->assertJsonPath('meta.total', 1);
});

it('la cuota la da por pagada su comprobante, avisa antes de vencer y suma al costo de tenerlo parado', function (): void {
    definirParametro(Casos08Parametro::CuotaPatenteAvisoDiasAntes, 3);
    actingAsRolInicial('Administración');
    $caso = aNombreDeAval();
    $cuota = ['ente' => 'municipio', 'periodo' => '2026-12', 'importe' => 5000, 'vence_el' => now()->addDays(3)->toDateString()];
    $uuid = $this->postJson("/api/v1/casos08/{$caso->uuid}/cuotas", $cuota)->assertOk()->assertJsonPath('data.cuotas.0.a_cargo_de.valor', 'aval')->json('data.cuotas.0.uuid');
    $this->postJson("/api/v1/casos08/{$caso->uuid}/cuotas", $cuota)->assertUnprocessable()->assertJsonPath('errors.regla', 'cuota_repetida');

    $this->artisan('casos08:vigilar')->assertSuccessful();
    expect(DB::table('avisos')->where('tipo', 'casos08_cuota_por_vencer')->count())->toBe(1);

    $this->postJson("/api/v1/casos08/{$caso->uuid}/cuotas/{$uuid}/pago", ['fecha' => now()->toDateString()])->assertUnprocessable();
    cargarEn08($caso, "cuotas/{$uuid}/pago")->assertOk()->assertJsonPath('data.cuotas.0.pagada', true)->assertJsonPath('data.costo_mantenimiento.de_la_empresa', 5000);
    cargarEn08($caso, 'venta', ['comprador' => 'Persona Ficticia'])->assertOk();
    cargarEn08($caso, 'multas', ['importe' => 700])->assertOk()->assertJsonPath('data.costo_mantenimiento.del_cliente', 700);
});

it('flota: entra, se paga el seguro, sale y puede volver a venta', function (): void {
    actingAsRolInicial('Administración');
    $caso = aNombreDeAval();
    $uuid = cargarEn08($caso, 'tenencias', ['tipo' => 'flota'])->assertOk()->json('data.tenencias.0.uuid');
    $this->getJson('/api/v1/casos08?pendiente=flota')->assertJsonPath('meta.total', 1);

    cargarEn08($caso, 'tenencias', ['tipo' => 'estadia'])->assertUnprocessable()->assertJsonPath('errors.regla', 'tenencia_abierta');
    cargarEn08($caso, "tenencias/{$uuid}/seguros", ['poliza' => 'POL-1', 'importe' => 900])->assertOk()->assertJsonPath('data.costo_mantenimiento.de_la_empresa', 900);
    cargarEn08($caso, "tenencias/{$uuid}/salida")->assertOk();
    $this->getJson('/api/v1/casos08?pendiente=flota')->assertJsonPath('meta.total', 0);
    cargarEn08($caso, 'venta', ['comprador' => 'Persona Ficticia'])->assertOk();
});

it('la denuncia de venta se pide siempre o caso por caso', function (): void {
    actingAsRolInicial('Administración');
    $caso = aNombreDeAval();
    cargarEn08($caso, 'denuncia')->assertUnprocessable()->assertJsonPath('errors.regla', 'sin_venta');
    cargarEn08($caso, 'venta', ['comprador' => 'Persona Ficticia'])->assertOk();
    $faltan = fn (): int => $this->getJson('/api/v1/casos08?pendiente=denuncia_de_venta')->json('meta.total');

    expect($faltan())->toBe(0);
    $this->putJson("/api/v1/casos08/{$caso->uuid}/denuncia-requerida", ['requerida' => true])->assertOk();
    expect($faltan())->toBe(1);
    $this->putJson("/api/v1/casos08/{$caso->uuid}/denuncia-requerida", ['requerida' => false])->assertOk();
    definirParametro(Casos08Parametro::DenunciaVentaObligatoria, true);
    expect($faltan())->toBe(0);
    Caso08::query()->update(['denuncia_requerida' => null]);
    expect($faltan())->toBe(1);
    cargarEn08($caso, 'denuncia')->assertOk()->assertJsonPath('data.denuncia.fecha', now()->toDateString());
    expect($faltan())->toBe(0);
});

it('Supervisión decide que vuelve a la baja; administración no', function (): void {
    Event::fake([CasoVolvioALaBaja::class]);
    $caso = caso08DePrueba(Variante08::RecuperoRobo);
    $ruta = "/api/v1/casos08/{$caso->uuid}/vuelve-a-la-baja";

    actingAsRolInicial('Administración');
    cargarEn08($caso, 'compras', ['tipo' => 'factura_compania', 'numero' => 'A-1'])->assertOk();
    $this->postJson($ruta, ['motivo' => 'La deuda supera el valor'])->assertForbidden();

    $supervisora = actingAsRolInicial('Supervisión y dirección');
    $this->postJson($ruta)->assertUnprocessable();
    $this->postJson($ruta, ['motivo' => 'La deuda supera el valor'])->assertOk()
        ->assertJsonPath('data.vuelve_a_la_baja.motivo', 'La deuda supera el valor')->assertJsonCount(1, 'data.compras')
        ->assertJsonPath('data.vuelve_a_la_baja.quien', $supervisora->name)->assertJsonPath('data.vuelve_a_la_baja.cuando', now()->toIso8601String());

    expect(app(CasoBloqueos::class)->seDesarma($caso->id))->toBeTrue()->and($caso->refresh()->estado)->toBe(CasoEstado::Activo);
    Event::assertDispatchedTimes(CasoVolvioALaBaja::class, 1);
    $this->getJson('/api/v1/casos08')->assertOk()->assertJsonPath('meta.total', 0);
});

it('Supervisión mira pero no carga, y los demás no entran', function (): void {
    $caso = caso08DePrueba(Variante08::RecuperoRobo);

    actingAsRolInicial('Supervisión y dirección');
    $this->getJson("/api/v1/casos08/{$caso->uuid}")->assertOk();
    $this->getJson('/api/v1/casos08/resumen')->assertOk();
    datosDeEntrada($caso, ['lleva_factura' => true])->assertForbidden();
    cargarEn08($caso, 'multas', ['importe' => 1])->assertForbidden();

    actingAsRolInicial('Depósito y logística');
    $this->getJson('/api/v1/casos08')->assertForbidden();
    $this->getJson("/api/v1/casos08/{$caso->uuid}")->assertForbidden();
});

function controlarExencion(Caso $caso, array $cuotas, ?int $avisaHasta = null): TestResponse
{
    return test()->putJson("/api/v1/casos08/{$caso->uuid}/exencion/cuotas", ['cuotas' => $cuotas, 'avisa_hasta_centesimas' => $avisaHasta]);
}

it('la exención se controla contando cuotas: viene precargado el valor general y se puede cambiar por vehículo', function (): void {
    actingAsRolInicial('Administración');
    $caso = aNombreDeAval();
    $this->getJson("/api/v1/casos08/{$caso->uuid}")->assertJsonPath('data.exencion.avisa_hasta_centesimas', 200)
        ->assertJsonPath('data.exencion.avisa_hasta_propio', false)->assertJsonPath('data.exencion.cierra', null);

    // Dos y media está bien; el mismo vehículo, con un valor propio más alto, no.
    $dosYMedia = [['cuota' => '2/2026', 'tipo' => 'media'], ['cuota' => '3/2026', 'tipo' => 'completa'], ['cuota' => '4/2026', 'tipo' => 'completa']];
    controlarExencion($caso, $dosYMedia)->assertJsonPath('data.exencion.cierra', true);
    controlarExencion($caso, $dosYMedia, 250)->assertJsonPath('data.exencion.cierra', false)->assertJsonPath('data.exencion.avisa_hasta_propio', true);

    // La parcial suma lo que registre administración.
    controlarExencion($caso, [['cuota' => '5/2026', 'tipo' => 'parcial']])->assertUnprocessable();
    controlarExencion($caso, [...$dosYMedia, ['cuota' => '5/2026', 'tipo' => 'parcial', 'centesimas' => 30]])->assertJsonPath('data.exencion.suma_centesimas', 280);
    controlarExencion($caso, [])->assertJsonPath('data.exencion.cierra', null);
});

it('el valor general de la exención es configurable y, sin definir, no acusa nada', function (): void {
    actingAsRolInicial('Administración');
    $caso = aNombreDeAval();
    $dos = [['cuota' => '3/2026', 'tipo' => 'completa'], ['cuota' => '4/2026', 'tipo' => 'completa']];

    controlarExencion($caso, $dos)->assertJsonPath('data.exencion.cierra', false);
    definirParametro(Casos08Parametro::ExencionAvisaHastaCuotas, 1);
    controlarExencion($caso, $dos)->assertJsonPath('data.exencion.cierra', true);
    definirParametro(Casos08Parametro::ExencionAvisaHastaCuotas, null);
    controlarExencion($caso, $dos)->assertJsonPath('data.exencion.cierra', null)->assertJsonPath('data.exencion.avisa_hasta_centesimas', null);
});

it('la lista muestra primero los que falta transferir a nombre de Aval', function (): void {
    actingAsRolInicial('Administración');
    aNombreDeAval();
    $enEspera = caso08DePrueba(Variante08::PagoDiferencia, 'ZZ998ZZ');
    datosDeEntrada($enEspera, ['lleva_factura' => false])->assertOk();
    caso08DePrueba(Variante08::RecuperoRobo, 'ZZ997ZZ');
    $nuevo = caso08DePrueba(Variante08::PagoDiferencia, 'ZZ996ZZ');
    datosDeEntrada($nuevo, ['lleva_factura' => false])->assertOk();

    expect(collect($this->getJson('/api/v1/casos08')->assertOk()->json('data'))->pluck('caso.dominio')->all())
        ->toBe(['ZZ997ZZ', 'ZZ996ZZ', 'ZZ998ZZ', 'ZZ999ZZ']);
});
