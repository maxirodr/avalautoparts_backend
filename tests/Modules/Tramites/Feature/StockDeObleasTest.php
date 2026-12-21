<?php

declare(strict_types=1);

use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Application\Services\MovimientosDeObleas;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Domain\Models\ObleaHistorial;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\Tramite;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Modules\Stock\Support\Piezas;
use Tests\Modules\Tramites\Support\Bajas;

beforeEach(function (): void {
    sembrarBase();
    Storage::fake('local');
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    actingAsRolInicial('Administración');
    $this->comprar = fn (int $cantidad = 10, string $tipo = 'definitiva'): string => $this->postJson('/api/v1/tramites/obleas/compras', ['tipo' => $tipo, 'cantidad' => $cantidad, 'fecha' => now()->toDateString()])
        ->assertCreated()->json('data.uuid');
    $this->llegan = fn (string $compra, array $datos) => $this->postJson("/api/v1/tramites/obleas/compras/{$compra}/llegadas", ['fecha' => now()->toDateString(), ...$datos]);
    $this->oblea = fn (string $numero): Oblea => Oblea::query()->where('numero', $numero)->sole();
    $this->asignar = function (string $numero, Tramite $tramite): Pieza {
        $pieza = Piezas::nueva(casoId: $tramite->caso_id, rp: 900001, catalogoId: PiezaCatalogo::factory()->create()->id);
        app(MovimientosDeObleas::class)->asignar(($this->oblea)($numero), $pieza->id, $tramite->id, $tramite->caso_id, null);

        return $pieza;
    };
});

it('se ve cuántas se compraron, cuántas llegaron, cuántas se asignaron y el número de cada disponible', function (): void {
    $compra = ($this->comprar)();
    ($this->llegan)($compra, ['desde' => 'AB00000001', 'hasta' => 'AB00000003'])->assertOk()->assertJsonPath('data.llegaron', 3);
    ($this->llegan)($compra, ['numeros' => ['ab-00000007']])->assertOk()->assertJsonPath('data.llegaron', 4);
    $tramite = Bajas::enviada(1, 'ipv');
    ($this->asignar)('AB00000002', $tramite);

    $this->getJson('/api/v1/tramites/obleas/resumen')->assertOk()
        ->assertJsonPath('data.por_tipo.definitiva', ['compradas' => 10, 'llegadas' => 4, 'asignadas' => 1, 'dadas_de_baja' => 0, 'disponibles' => 3]);
    expect($this->getJson('/api/v1/tramites/obleas?estado=disponible&tipo=definitiva')->json('data.*.numero'))->toBe(['AB00000001', 'AB00000003', 'AB00000007'])
        ->and($this->getJson("/api/v1/tramites/obleas?tramite={$tramite->uuid}")->json('data.*.numero'))->toBe(['AB00000002'])
        ->and(ObleaHistorial::query()->count())->toBe(5);
});

it('las históricas conservan sus ceros en el rango', function (): void {
    ($this->llegan)(($this->comprar)(3, 'historica'), ['desde' => '00012399', 'hasta' => '00012401'])->assertOk();

    expect(Oblea::query()->orderBy('id')->pluck('numero')->all())->toBe(['00012399', '00012400', '00012401']);
});

it('entran todas o ninguna, y dice cuál está mal', function (): void {
    $compra = ($this->comprar)();
    ($this->llegan)($compra, ['numeros' => ['AB00000001']])->assertOk();

    ($this->llegan)($compra, ['numeros' => ['AB00000002', 'AB00000001']])->assertUnprocessable()->assertJsonPath('errors.regla', 'oblea_ya_existe');
    ($this->llegan)($compra, ['numeros' => ['AB00000002', 'ab00000002']])->assertJsonPath('errors.regla', 'oblea_repetida');
    ($this->llegan)($compra, ['numeros' => ['00012345']])->assertJsonPath('errors.regla', 'oblea_de_otro_tipo');
    ($this->llegan)($compra, ['numeros' => ['cualquiera']])->assertJsonPath('errors.regla', 'oblea_formato_desconocido');
    ($this->llegan)($compra, ['desde' => 'AB00000009', 'hasta' => 'AB00000005'])->assertJsonPath('errors.regla', 'rango_invalido');
    ($this->llegan)($compra, ['desde' => 'AB00000005', 'hasta' => 'AC00000009'])->assertJsonPath('errors.regla', 'rango_invalido');
    ($this->llegan)($compra, ['numeros' => ['AB00000002'], 'desde' => 'AB00000003', 'hasta' => 'AB00000004'])->assertUnprocessable();
    expect(Oblea::query()->count())->toBe(1);
});

it('si llegan más de las compradas pregunta antes de cargarlas', function (): void {
    $compra = ($this->comprar)(2);
    $tres = ['desde' => 'AB00000001', 'hasta' => 'AB00000003'];

    ($this->llegan)($compra, $tres)->assertConflict()->assertJsonPath('errors.confirmacion.tipo', 'llegan_mas_obleas');
    ($this->llegan)($compra, [...$tres, 'confirmar' => true])->assertOk()->assertJsonPath('data.llegaron', 3);
});

it('una oblea perdida antes de asignar sale del stock, y después se le adjunta la denuncia', function (): void {
    ($this->llegan)(($this->comprar)(), ['numeros' => ['AB00000001']])->assertOk();
    $uuid = ($this->oblea)('AB00000001')->uuid;
    $denunciar = fn () => $this->post("/api/v1/tramites/obleas/{$uuid}/denuncia", ['archivo' => UploadedFile::fake()->createWithContent('denuncia.pdf', "%PDF-1.4\n%fin")], ['Accept' => 'application/json']);

    $denunciar()->assertUnprocessable();
    $this->postJson("/api/v1/tramites/obleas/{$uuid}/perdida")->assertUnprocessable();
    $this->postJson("/api/v1/tramites/obleas/{$uuid}/perdida", ['motivo' => 'Se mojó'])->assertOk()->assertJsonPath('data.estado', 'dada_de_baja');
    $denunciar()->assertOk()->assertJsonPath('data.estado', 'denunciada');

    expect(($this->oblea)('AB00000001')->denuncia_archivo_id)->not->toBeNull();
    $this->getJson('/api/v1/tramites/obleas/resumen')
        ->assertJsonPath('data.por_tipo.definitiva.disponibles', 0)->assertJsonPath('data.por_tipo.definitiva.dadas_de_baja', 1);
});

it('perdida después de asignar, sigue siendo de su pieza, que queda solo para venta directa', function (): void {
    ($this->llegan)(($this->comprar)(), ['numeros' => ['AB00000001']])->assertOk();
    $pieza = ($this->asignar)('AB00000001', Bajas::enviada(1, 'ipv'));
    $perder = fn () => $this->postJson('/api/v1/tramites/obleas/'.($this->oblea)('AB00000001')->uuid.'/perdida', ['motivo' => 'Se despegó'])->assertOk();

    $perder()->assertJsonPath('data.estado', 'asignada');
    $perder();

    expect($pieza->refresh()->solo_venta_directa)->toBeTrue()->and(($this->oblea)('AB00000001')->pieza_id)->toBe($pieza->id);
    actingAsRolInicial('Vendedor');
    $historia = $this->getJson("/api/v1/stock/piezas/{$pieza->uuid}")->assertOk()->assertJsonPath('data.solo_venta_directa', true)->json('data.historia.*.que');
    expect(array_count_values($historia)['venta_directa'])->toBe(1);
});

it('no existe ninguna ruta para reasignar, duplicar, editar ni borrar una oblea', function (): void {
    $rutas = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => str_contains($r->uri(), 'obleas') && ! in_array('GET', $r->methods(), true))
        ->map(fn ($r) => $r->methods()[0].' '.str_replace('api/v1/tramites/obleas/', '', $r->uri()));

    expect($rutas->sort()->values()->all())->toBe(['POST compras', 'POST compras/{compra}/llegadas', 'POST {oblea}/denuncia', 'POST {oblea}/perdida']);
});

it('avisa que conviene reponer cuando hay menos que lo que se usa por mes, una vez por semana', function (): void {
    $piezas = PiezaCatalogo::factory()->count(4)->create()->all();
    Bajas::armando(1, piezas: $piezas);
    Bajas::armando(2, 'ipv', $piezas);
    $correr = fn () => $this->artisan('tramites:controlar-obleas')->assertSuccessful();
    ($this->llegan)(($this->comprar)(), ['desde' => 'AB00000001', 'hasta' => 'AB00000002'])->assertOk();

    // 8 piezas pedidas en 3 meses: 2,67 por mes, se redondea para arriba.
    $this->getJson('/api/v1/tramites/obleas/resumen')->assertJsonPath('data.reposicion.nivel', 3)
        ->assertJsonPath('data.reposicion.reponer', true)->assertJsonPath('data.reposicion.piezas_por_vehiculo', 4);
    $correr();
    $correr();
    expect(Aviso::query()->where('tipo', 'stock_obleas_bajo')->count())->toBe(1);

    ($this->llegan)(($this->comprar)(), ['numeros' => ['AB00000003']])->assertOk();
    $this->travel(8)->days();
    $correr();
    expect(Aviso::query()->where('tipo', 'stock_obleas_bajo')->count())->toBe(1);
});

it('el depósito ve qué obleas ya puede pegar: en el 04D con la aprobación, en el IPV al asignarlas', function (): void {
    ($this->llegan)(($this->comprar)(), ['desde' => 'AB00000001', 'hasta' => 'AB00000003'])->assertOk();
    $fisica = Bajas::enviada(1);
    ($this->asignar)('AB00000001', $fisica);
    $delIpv = ($this->asignar)('AB00000002', Bajas::enviada(2, 'ipv'));
    $paraPegar = fn (): array => $this->getJson('/api/v1/tramites/obleas/para-pegar')->assertOk()->json('data.*.numero');

    actingAsRolInicial('Depósito y logística');
    expect($paraPegar())->toBe(['AB00000002']);
    $this->getJson("/api/v1/stock/piezas/{$delIpv->uuid}")->assertOk()->assertJsonPath('data.oblea_se_puede_pegar', true);
    $this->getJson('/api/v1/tramites/obleas')->assertForbidden();

    actingAsRolInicial('Administración');
    $this->postJson("/api/v1/tramites/{$fisica->uuid}/finalizar")->assertOk();
    actingAsRolInicial('Depósito y logística');
    expect($paraPegar())->toBe(['AB00000001', 'AB00000002']);
});

it('el mostrador muestra la pieza pendiente con el paso de su trámite, y lo actualiza cuando cambia', function (): void {
    $tramite = Bajas::armando(1);
    $pieza = Piezas::nueva(casoId: 1, rp: 900001, catalogoId: PiezaCatalogo::factory()->create()->id);
    $paso = fn (): ?string => MostradorPieza::query()->where('pieza_id', $pieza->id)->sole()->paso_tramite;
    $this->artisan('mostrador:reconstruir')->assertSuccessful();
    expect($paso())->toBe('armando');

    $this->postJson("/api/v1/tramites/{$tramite->uuid}/documentacion-en-bahia")->assertOk();
    $this->postJson("/api/v1/tramites/{$tramite->uuid}/enviar")->assertOk();
    expect($paso())->toBe('enviado');

    actingAsRolInicial('Vendedor');
    $this->getJson("/api/v1/stock/piezas/{$pieza->uuid}")->assertOk()->assertJsonPath('data.paso_del_tramite', 'enviado')
        ->assertJsonPath('data.momentos', ['en_el_certificado' => false, 'oblea_pegada' => false, 'habilitada' => false]);
});
