<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Models\DocumentoCaso;
use App\Modules\Stock\Application\Actions\CargarPiezasDelVehiculoAction;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Application\Services\MovimientosDeObleas;
use App\Modules\Tramites\Database\Seeders\PiezasCatalogoSeeder;
use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\OrigenOblea;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PlanillaEnte;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramitePieza;
use App\Shared\Obleas\NumeroOblea;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Tests\Fixtures\Tramites\PlanillasFicticias;
use Tests\Modules\Stock\Support\Piezas;
use Tests\Modules\Tramites\Support\Bajas;
use Tests\Modules\Tramites\Support\PlanillaDePrueba;

beforeEach(function (): void {
    $directorio = (string) config('tramites.planilla_ente.poppler_bin_dir');
    if ($directorio === '' && (new ExecutableFinder)->find('pdftotext') === null) {
        $this->markTestSkipped('poppler-utils no está instalado (POPPLER_BIN_DIR o PATH).');
    }

    sembrarBase();
    Storage::fake('local');
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    [$this->capot, $this->puerta, $this->faro] = array_map(
        static fn (string $nombre): PiezaCatalogo => PiezaCatalogo::factory()->create(['descripcion' => $nombre]),
        ['CAPOT PRUEBA', 'PUERTA PRUEBA', 'FARO PRUEBA'],
    );
    $this->subir = fn (Tramite $t, UploadedFile $pdf) => $this->post("/api/v1/tramites/{$t->uuid}/planillas", ['archivo' => $pdf], ['Accept' => 'application/json']);
    $this->cargar = fn (string $uuid, bool $confirmar = false) => $this->postJson("/api/v1/tramites/planillas/{$uuid}/cargar", ['confirmar' => $confirmar]);
    $this->subirYCargar = function (Tramite $t, UploadedFile $pdf, bool $confirmar = false) {
        $uuid = ($this->subir)($t, $pdf)->assertCreated()->json('data.uuid');

        return ($this->cargar)($uuid, $confirmar)->assertOk();
    };
    $this->enStock = fn (string $numero): Oblea => app(MovimientosDeObleas::class)
        ->alta(NumeroOblea::parse($numero), TipoOblea::Definitiva, OrigenOblea::StockPropio, ObleaEstado::Disponible, null);
});

it('sube la planilla de un 04D de dos hojas y carga cada pieza con la oblea que le asignó el ente', function (): void {
    $this->seed(PiezasCatalogoSeeder::class);
    PiezaCatalogo::query()->update(['activo' => true]);
    $fixture = PlanillasFicticias::baja04d();
    $declaradas = PiezaCatalogo::query()->whereIn('codigo_oficial', array_column($fixture['renglones'], 'codigo'))->get();
    $declaradas->each(static fn (PiezaCatalogo $p) => $p->update(['tiene_numero_grabado' => false]));
    $tramite = Bajas::enviada(1, 'baja_04d', array_values($declaradas->all()));
    actingAsRolInicial('Administración');

    $subida = ($this->subir)($tramite, PlanillaDePrueba::archivo($fixture['hojas']))->assertCreated()
        ->assertJsonPath('data.totales', ['listos' => 41, 'a_revisar' => 0, 'con_error' => 0, 'cargados' => 0]);
    expect(Pieza::query()->count())->toBe(0);

    ($this->cargar)($subida->json('data.uuid'))->assertOk()->assertJsonPath('data.estado', 'aplicada')->assertJsonPath('data.totales.cargados', 41);

    $cargadas = Pieza::query()->where('caso_id', 1)->get()->keyBy('id');
    $porOblea = Oblea::query()->get()->mapWithKeys(fn (Oblea $o): array => [$o->numero => $declaradas->firstWhere('id', $cargadas[$o->pieza_id]->pieza_catalogo_id)?->codigo_oficial])->all();
    $esperado = array_column($fixture['renglones'], 'codigo', 'numero');
    ksort($porOblea);
    ksort($esperado);
    expect($porOblea)->toBe($esperado)
        ->and($cargadas->every(fn (Pieza $p): bool => $p->con_documentacion && $p->habilitacion === HabilitacionPieza::Autorizada && $p->confirmacion === ConfirmacionPieza::Sugerida))->toBeTrue();
});

it('en la baja digital las obleas salen del stock propio y se descuentan', function (): void {
    $this->seed(PiezasCatalogoSeeder::class);
    PiezaCatalogo::query()->update(['activo' => true, 'tiene_numero_grabado' => false]);
    $fixture = PlanillasFicticias::ipv();
    $tramite = Bajas::enviada(1, 'ipv', array_values(PiezaCatalogo::query()->whereIn('codigo_oficial', array_column($fixture['renglones'], 'codigo'))->get()->all()));
    actingAsRolInicial('Administración');
    $numeros = array_column($fixture['renglones'], 'numero');

    $uuid = ($this->subir)($tramite, PlanillaDePrueba::archivo($fixture['hojas']))->assertCreated()
        ->assertJsonPath('data.totales.con_error', 86)->assertJsonPath('data.renglones.0.resultado', 'oblea_sin_stock')->json('data.uuid');

    array_map($this->enStock, $numeros);
    $this->getJson("/api/v1/tramites/planillas/{$uuid}")->assertOk()->assertJsonPath('data.totales.listos', 86);
    ($this->cargar)($uuid)->assertOk()->assertJsonPath('data.estado', 'aplicada');

    expect(Oblea::query()->where('estado', ObleaEstado::Asignada)->where('tramite_id', $tramite->id)->count())->toBe(86)
        ->and(Oblea::query()->where('estado', ObleaEstado::Disponible)->count())->toBe(0);
});

it('el mismo archivo dos veces no duplica nada', function (): void {
    $tramite = Bajas::enviada(piezas: [$this->capot]);
    actingAsRolInicial('Administración');
    $pdf = fn (): UploadedFile => PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA']);

    ($this->subirYCargar)($tramite, $pdf());
    ($this->subirYCargar)($tramite, $pdf());

    expect(PlanillaEnte::query()->count())->toBe(1)->and(Pieza::query()->count())->toBe(1)
        ->and(Oblea::query()->count())->toBe(1)->and(DocumentoCaso::query()->count())->toBe(1);
});

it('usa la pieza que ya estaba en el stock, sin darla por vista', function (): void {
    $tramite = Bajas::enviada(piezas: [$this->capot]);
    $pieza = Piezas::nueva(casoId: 1, catalogoId: $this->capot->id, conDocumentacion: false);
    actingAsRolInicial('Administración');

    ($this->subirYCargar)($tramite, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA']));

    expect(Pieza::query()->count())->toBe(1)->and($pieza->refresh()->con_documentacion)->toBeTrue()
        ->and($pieza->habilitacion)->toBe(HabilitacionPieza::Autorizada)->and($pieza->confirmacion)->toBe(ConfirmacionPieza::Sugerida)
        ->and(TramitePieza::query()->sole()->pieza_id)->toBe($pieza->id);
});

it('si el trámite ya estaba finalizado, las piezas entran habilitadas', function (): void {
    $tramite = Bajas::finalizada(piezas: [$this->capot]);
    actingAsRolInicial('Administración');

    ($this->subirYCargar)($tramite, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA']));

    expect(Pieza::query()->sole()->habilitacion)->toBe(HabilitacionPieza::Habilitada);
});

it('rechaza la planilla de otro vehículo o de otro circuito, y no guarda nada', function (): void {
    $tramite = Bajas::enviada(piezas: [$this->capot]);
    $digital = Bajas::enviada(2, 'ipv');
    actingAsRolInicial('Administración');

    ($this->subir)($tramite, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA'], dominio: 'ZZ888ZZ'))
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'planilla_de_otro_vehiculo');
    ($this->subir)($digital, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA']))
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'planilla_de_otro_circuito');
    ($this->subir)($tramite, UploadedFile::fake()->createWithContent('otra.pdf', "%PDF-1.4\nroto"))->assertUnprocessable();
    ($this->subir)($tramite, UploadedFile::fake()->image('foto.jpg'))->assertJsonValidationErrorFor('archivo');

    expect(PlanillaEnte::query()->count())->toBe(0)->and(DocumentoCaso::query()->count())->toBe(0);
});

it('no se carga antes de registrar el envío al ente', function (): void {
    $tramite = Bajas::armando(piezas: [$this->capot]);
    actingAsRolInicial('Administración');
    $uuid = ($this->subir)($tramite, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA']))->assertCreated()->assertJsonPath('data.se_puede_cargar', false)->json('data.uuid');

    ($this->cargar)($uuid)->assertUnprocessable()->assertJsonPath('errors.regla', 'tramite_sin_enviar');
});

it('lo que no se reconoce lo decide una persona, y lo puede dejar recordado', function (): void {
    $tramite = Bajas::enviada(piezas: [$this->capot, $this->puerta]);
    actingAsRolInicial('Administración');
    $uuid = ($this->subir)($tramite, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA', '0099000002' => 'PTA DE PRUEBA']))->assertCreated()
        ->assertJsonPath('data.totales.a_revisar', 1)->assertJsonPath('data.renglones.1.resultado', 'codigo_desconocido')->json('data.uuid');

    ($this->cargar)($uuid)->assertConflict()->assertJsonPath('errors.confirmacion.tipo', 'planilla_incompleta');
    ($this->cargar)($uuid, true)->assertOk()->assertJsonPath('data.estado', 'con_errores')->assertJsonPath('data.totales.cargados', 1);
    expect(TramitePieza::query()->whereNotNull('destildada_at')->count())->toBe(0);

    $this->putJson("/api/v1/tramites/planillas/{$uuid}/renglones", ['filas' => [['fila' => 2, 'pieza_uuid' => $this->puerta->uuid, 'recordar' => true]]])
        ->assertOk()->assertJsonPath('data.totales.listos', 2);
    ($this->cargar)($uuid)->assertOk()->assertJsonPath('data.estado', 'aplicada');
    expect(Pieza::query()->count())->toBe(2)->and(Oblea::query()->count())->toBe(2);

    $this->putJson("/api/v1/tramites/planillas/{$uuid}/renglones", ['filas' => [['fila' => 2, 'pieza_uuid' => $this->faro->uuid]]])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'planilla_fila_ya_cargada');

    ($this->subir)(Bajas::enviada(2, piezas: [$this->puerta]), PlanillaDePrueba::baja04d(['0099000009' => 'PTA DE PRUEBA']))
        ->assertCreated()->assertJsonPath('data.totales.listos', 1);
});

it('la que vino sin declarar queda a revisar, y la declarada que no vino se destilda', function (): void {
    $tramite = Bajas::enviada(piezas: [$this->capot, $this->puerta]);
    actingAsRolInicial('Administración');
    $uuid = ($this->subir)($tramite, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA', '0099000002' => 'FARO PRUEBA']))->assertCreated()
        ->assertJsonPath('data.renglones.1.resultado', 'no_declarada')
        ->assertJsonPath('data.declaradas_que_no_vinieron.0.pieza_uuid', $this->puerta->uuid)->json('data.uuid');

    $this->putJson("/api/v1/tramites/planillas/{$uuid}/renglones", ['filas' => [['fila' => 2, 'pieza_uuid' => $this->faro->uuid]]])->assertOk();
    ($this->cargar)($uuid)->assertOk();

    $renglones = TramitePieza::query()->get()->keyBy('pieza_catalogo_id');
    expect($renglones[$this->puerta->id]->destildada_at)->not->toBeNull()
        ->and($renglones[$this->faro->id]->figura_en_planilla)->toBeTrue()->and($renglones[$this->faro->id]->congelada)->toBeFalse()
        ->and($renglones[$this->capot->id]->numero_etiqueta)->toBe('0099000001');
});

it('una oblea que ya es de otra pieza bloquea su renglón, aunque venga con otra cantidad de ceros', function (): void {
    $otro = Bajas::enviada(2, piezas: [$this->puerta]);
    actingAsRolInicial('Administración');
    ($this->subirYCargar)($otro, PlanillaDePrueba::baja04d(['0099000001' => 'PUERTA PRUEBA']));

    $tramite = Bajas::enviada(piezas: [$this->capot, $this->faro]);
    $uuid = ($this->subir)($tramite, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA', '0099000002' => 'FARO PRUEBA']))->assertCreated()
        ->assertJsonPath('data.renglones.0.resultado', 'oblea_duplicada')->assertJsonPath('data.renglones.0.grupo', 'con_error')->json('data.uuid');
    ($this->cargar)($uuid, true)->assertOk();

    expect(Oblea::query()->where('numero_sin_ceros', '99000001')->sole()->pieza_id)->toBe(Pieza::query()->where('caso_id', 2)->sole()->id)
        ->and(Pieza::query()->where('caso_id', 1)->count())->toBe(1);
});

it('una planilla corregida suma lo que falta y no le cambia la oblea a ninguna pieza', function (): void {
    $tramite = Bajas::enviada(piezas: [$this->capot, $this->puerta]);
    actingAsRolInicial('Administración');
    ($this->subirYCargar)($tramite, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA']));

    $uuid = ($this->subir)($tramite, PlanillaDePrueba::baja04d(['0099000007' => 'CAPOT PRUEBA', '0099000002' => 'PUERTA PRUEBA']))->assertCreated()
        ->assertJsonPath('data.renglones.0.resultado', 'pieza_con_otra_oblea')->json('data.uuid');
    ($this->cargar)($uuid, true)->assertOk();

    $renglones = TramitePieza::query()->orderBy('pieza_catalogo_id')->pluck('numero_etiqueta', 'pieza_catalogo_id')->all();
    expect($renglones)->toBe([$this->capot->id => '0099000001', $this->puerta->id => '0099000002'])
        ->and(TramitePieza::query()->whereNotNull('destildada_at')->count())->toBe(0)
        ->and(PlanillaEnte::query()->latest('id')->first()?->reemplaza_id)->not->toBeNull();
});

it('completa la ficha con lo que trae la planilla y muestra las diferencias sin pisar nada', function (): void {
    $tramite = Bajas::enviada(piezas: [$this->capot]);
    $caso = casoConId(1);
    $caso->formularios()->create(['parte' => 'vehiculo', 'tipo' => '04d', 'numero_certificado_baja' => '1234']);
    actingAsRolInicial('Administración');

    ($this->subirYCargar)($tramite, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA'], certificado: '9900001'))
        ->assertJsonPath('data.diferencias_con_la_ficha', [['campo' => 'numero_certificado_baja', 'en_la_ficha' => '1234', 'en_la_planilla' => '9900001']]);

    $formulario = $caso->formularios()->sole();
    expect($formulario->numero_certificado_baja)->toBe('1234')->and($formulario->numero_control)->toBe(PlanillasFicticias::CONTROL_04D);
});

it('la planilla queda entre los papeles del caso, y el depósito la puede imprimir', function (): void {
    $tramite = Bajas::enviada(piezas: [$this->capot]);
    actingAsRolInicial('Administración');
    $archivo = ($this->subirYCargar)($tramite, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA']))->json('data.archivo_uuid');
    expect(DocumentoCaso::query()->sole()->tipoDocumento->codigo)->toBe('planilla_ente');

    actingAsRolInicial('Depósito y logística');
    $this->getJson("/api/v1/tramites/{$tramite->uuid}/planillas")->assertOk()->assertJsonPath('data.0.archivo_uuid', $archivo);
    $this->get("/api/v1/archivos/{$archivo}")->assertOk();
    ($this->subir)($tramite, PlanillaDePrueba::baja04d(['0099000003' => 'FARO PRUEBA']))->assertForbidden();

    actingAsRolInicial('Vendedor');
    $this->get("/api/v1/archivos/{$archivo}")->assertForbidden();
});

it('si la planilla llegó antes que el vehículo, sus piezas se ofrecen recién cuando se lo recibe', function (): void {
    $tramite = Bajas::enviada(piezas: [$this->capot]);
    casoConId(1)->piezasPedidas()->create(['pieza_catalogo_uuid' => $this->capot->uuid, 'recuperable' => true, 'created_at' => now()]);
    $persona = actingAsRolInicial('Administración');
    ($this->subirYCargar)($tramite, PlanillaDePrueba::baja04d(['0099000001' => 'CAPOT PRUEBA']));
    $verMostrador = fn () => $this->getJson('/api/v1/stock/mostrador?'.http_build_query(['oblea' => '0099000001']));

    actingAsRolInicial('Vendedor');
    $verMostrador()->assertOk()->assertJsonCount(0, 'data');

    app(CargarPiezasDelVehiculoAction::class)->execute(1, fake()->uuid(), [], [$this->capot->uuid], $persona->id);
    expect(Pieza::query()->sole()->confirmacion)->toBe(ConfirmacionPieza::Confirmada);
    $verMostrador()->assertOk()->assertJsonCount(1, 'data');
});
