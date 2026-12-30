<?php

declare(strict_types=1);

use App\Modules\Stock\Contracts\DesarmeDePiezas;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Tramites\Application\Services\MovimientosDeObleas;
use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\OrigenOblea;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Domain\Models\ObleaHistorial;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Obleas\NumeroOblea;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\Stock\Support\Piezas;
use Tests\Modules\Tramites\Support\Bajas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    DB::table('ubicaciones_funciones')->insert(['ubicacion_id' => ubicacion('Ruta')->id, 'funcion' => 'guarda_autopartes']);
    $this->ruta = ubicacion('Ruta');
    $this->estante = Estanteria::query()->create(['ubicacion_id' => $this->ruta->id, 'nombre' => 'D-7', 'tipo' => 'estanteria', 'capacidad' => 1, 'activo' => true]);
    $this->recibir = fn (Pieza ...$piezas) => $this->postJson("/api/v1/stock/deposito/{$this->ruta->uuid}/recepciones", ['piezas' => array_map(fn (Pieza $p): string => $p->uuid, $piezas)]);
    $this->obleaDe = function (Pieza $pieza, Tramite $tramite, string $numero): Oblea {
        $movimientos = app(MovimientosDeObleas::class);
        $oblea = $movimientos->alta(NumeroOblea::parse($numero), TipoOblea::Definitiva, OrigenOblea::EmitidaPorBaja, ObleaEstado::Emitida, null, $tramite->id);
        $movimientos->asignar($oblea, $pieza->id, $tramite->id, $pieza->caso_id, null);

        return $oblea;
    };
});

it('recibe las piezas sueltas que bajaron del predio y deja quién las recibió', function (): void {
    $una = Piezas::nueva(casoId: 1, rp: 91001, confirmacion: ConfirmacionPieza::Confirmada);
    $otra = Piezas::nueva(casoId: 2, rp: 91002, confirmacion: ConfirmacionPieza::Sugerida);
    app(DesarmeDePiezas::class)->desarmada($una->uuid, (string) Str::uuid7(), null);
    app(DesarmeDePiezas::class)->desarmada($otra->uuid, (string) Str::uuid7(), null);
    $deposito = actingAsRolInicial('Depósito y logística');

    $this->getJson('/api/v1/stock/deposito/sueltas')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.rp', 91001);
    ($this->recibir)($una, $otra)->assertOk()->assertJsonPath('data.recibidas', 2);

    expect($otra->refresh())->situacion->toBe(SituacionPieza::Desarmada)->ubicacion_id->toBe($this->ruta->id)
        ->recibida_por->toBe($deposito->id)->confirmacion->toBe(ConfirmacionPieza::Confirmada)
        ->and(PiezaHistorial::query()->where(['pieza_id' => $otra->id, 'created_by' => $deposito->id])->value('motivo'))->toBe('Recibida en el depósito Ruta');
    $this->getJson('/api/v1/stock/deposito/sueltas')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/stock/deposito/{$this->ruta->uuid}/por-ubicar")->assertOk()->assertJsonCount(2, 'data');
    ($this->recibir)($una)->assertOk()->assertJsonPath('data.recibidas', 0);
});

it('recibe de corrido el lote de un vehículo buscado por su RP', function (): void {
    $piezas = [Piezas::nueva(casoId: 3, rp: 91003), Piezas::nueva(casoId: 3, rp: 91003), Piezas::nueva(casoId: 3, rp: 91003, confirmacion: ConfirmacionPieza::Descartada)];
    actingAsRolInicial('Depósito y logística');

    $this->getJson('/api/v1/stock/deposito/lote?rp=91003')->assertOk()->assertJsonCount(2, 'data.piezas');
    ($this->recibir)($piezas[0], $piezas[1])->assertOk()->assertJsonPath('data.recibidas', 2);
    ($this->recibir)($piezas[2])->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_descartada');
    $this->getJson('/api/v1/stock/deposito/lote?rp=99999')->assertUnprocessable()->assertJsonValidationErrors('rp');
});

it('no recibe en una ubicación que no guarda autopartes ni las piezas de un vehículo que no se desarma', function (): void {
    $pieza = Piezas::nueva(casoId: 4, rp: 91004);
    casoConId(5, 91005, complicado: true);
    $bloqueada = Piezas::nueva(casoId: 5, rp: 91005);
    actingAsRolInicial('Depósito y logística');

    $this->postJson('/api/v1/stock/deposito/'.ubicacion('Centro')->uuid.'/recepciones', ['piezas' => [$pieza->uuid]])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'no_es_deposito');
    ($this->recibir)($bloqueada)->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_no_se_desarma');
    expect($pieza->refresh()->situacion)->toBe(SituacionPieza::Puesta);
});

it('pega la oblea que el ente le asignó cuando el trámite lo habilita, una sola vez', function (): void {
    $pieza = Piezas::nueva(casoId: 6, rp: 91006);
    $oblea = ($this->obleaDe)($pieza, Bajas::finalizada(6), '0012345678');
    $deposito = actingAsRolInicial('Depósito y logística');
    ($this->recibir)($pieza)->assertOk();
    $uuid = (string) Str::uuid7();

    $this->postJson("/api/v1/stock/piezas/{$pieza->uuid}/oblea", ['codigo' => '12345678', 'uuid' => $uuid])->assertOk()->assertJsonPath('data.pegada', true);
    $this->postJson("/api/v1/stock/piezas/{$pieza->uuid}/oblea", ['codigo' => '12345678', 'uuid' => $uuid])->assertOk();

    expect($oblea->refresh()->pegada_por)->toBe($deposito->id)
        ->and(ObleaHistorial::query()->where(['oblea_id' => $oblea->id, 'motivo' => 'Pegada en su pieza'])->count())->toBe(1)
        ->and(PiezaHistorial::query()->where(['pieza_id' => $pieza->id, 'maquina' => 'oblea'])->count())->toBe(1);
});

it('no toma una oblea que no es la de la pieza, ni antes de la aprobación, ni con la pieza en el vehículo', function (): void {
    $pieza = Piezas::nueva(casoId: 7, rp: 91007);
    $otra = Piezas::nueva(casoId: 7, rp: 91007);
    $tramite = Bajas::finalizada(7);
    ($this->obleaDe)($pieza, $tramite, 'AB00000011');
    ($this->obleaDe)($otra, $tramite, 'AB00000012');
    $pendiente = Piezas::nueva(casoId: 8, rp: 91008);
    ($this->obleaDe)($pendiente, Bajas::enviada(8), 'AB00000013');
    actingAsRolInicial('Depósito y logística');
    $pegar = fn (Pieza $p, string $codigo) => $this->postJson("/api/v1/stock/piezas/{$p->uuid}/oblea", ['codigo' => $codigo, 'uuid' => (string) Str::uuid7()]);

    $pegar($pieza, 'AB00000011')->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_en_el_vehiculo');
    ($this->recibir)($pieza, $pendiente)->assertOk();
    $pegar($pieza, 'AB00000012')->assertUnprocessable()->assertJsonPath('errors.regla', 'oblea_no_es_de_la_pieza');
    $pegar($pieza, 'no es un número')->assertUnprocessable()->assertJsonPath('errors.regla', 'oblea_ilegible');
    $pegar($pendiente, 'AB00000013')->assertUnprocessable()->assertJsonPath('errors.regla', 'oblea_todavia_no_se_pega');

    expect(Oblea::query()->whereNotNull('pegada_at')->count())->toBe(0)
        ->and(Oblea::query()->where('numero', 'AB00000012')->value('pieza_id'))->toBe($otra->id);
});

it('ubica la pieza recibida en una estantería del depósito con su estado; la capacidad informa y no limita', function (): void {
    [$una, $otra] = [Piezas::nueva(casoId: 9, rp: 91009), Piezas::nueva(casoId: 9, rp: 91009)];
    $deposito = actingAsRolInicial('Depósito y logística');
    $ubicar = fn (Pieza $p) => $this->postJson("/api/v1/stock/piezas/{$p->uuid}/ubicacion", ['estanteria' => $this->estante->uuid, 'estado_conservacion' => 'bueno', 'observacion' => 'Un raspón']);

    $ubicar($una)->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_sin_recibir');
    ($this->recibir)($una, $otra)->assertOk();
    $ubicar($una)->assertOk()->assertJsonPath('data.estanteria', 'D-7');
    $ubicar($otra)->assertOk();

    expect($una->refresh())->situacion->toBe(SituacionPieza::EnEstanteria)->estanteria_id->toBe($this->estante->id)
        ->estado_conservacion->value->toBe('bueno')->observacion->toBe('Un raspón')
        ->and(PiezaHistorial::query()->where(['pieza_id' => $una->id, 'estanteria_hacia_id' => $this->estante->id, 'created_by' => $deposito->id])->exists())->toBeTrue();
    $this->getJson('/api/v1/stock/depositos')->assertOk()->assertJsonPath('data.0.estanterias.0.libres', 0);
});

it('no ubica en la estantería de otro depósito una pieza que está en este', function (): void {
    DB::table('ubicaciones_funciones')->insert(['ubicacion_id' => ubicacion('Centro')->id, 'funcion' => 'guarda_autopartes']);
    $ajena = Estanteria::query()->create(['ubicacion_id' => ubicacion('Centro')->id, 'nombre' => 'C-1', 'tipo' => 'estanteria', 'activo' => true]);
    $pieza = Piezas::nueva(casoId: 10, rp: 91010);
    actingAsRolInicial('Depósito y logística');
    ($this->recibir)($pieza)->assertOk();

    $this->postJson("/api/v1/stock/piezas/{$pieza->uuid}/ubicacion", ['estanteria' => $ajena->uuid])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_en_otro_lugar');
});

it('la orden de desarme lista saca la pieza del vehículo una sola vez', function (): void {
    $pieza = Piezas::nueva(casoId: 11, rp: 91011, confirmacion: ConfirmacionPieza::Confirmada);
    $orden = (string) Str::uuid7();

    app(DesarmeDePiezas::class)->desarmada($pieza->uuid, $orden, null);
    app(DesarmeDePiezas::class)->desarmada($pieza->uuid, $orden, null);

    expect($pieza->refresh()->situacion)->toBe(SituacionPieza::Desarmada)
        ->and(PiezaHistorial::query()->where(['pieza_id' => $pieza->id, 'referencia_id' => $orden])->count())->toBe(1)
        ->and(reglaViolada(fn () => app(DesarmeDePiezas::class)->desarmada($pieza->uuid, (string) Str::uuid7(), null)))->toBe('pieza_no_esta_puesta');
});

it('quien no trabaja en el depósito no recibe, no pega obleas ni ubica', function (string $rol): void {
    $pieza = Piezas::nueva(casoId: 12, rp: 91012);
    actingAsRolInicial($rol);

    ($this->recibir)($pieza)->assertForbidden();
    $this->postJson("/api/v1/stock/piezas/{$pieza->uuid}/oblea", ['codigo' => 'AB00000001', 'uuid' => (string) Str::uuid7()])->assertForbidden();
    $this->postJson("/api/v1/stock/piezas/{$pieza->uuid}/ubicacion", ['estanteria' => $this->estante->uuid])->assertForbidden();
    $this->getJson('/api/v1/stock/deposito/sueltas')->assertForbidden();
})->with(['Vendedor', 'Supervisión y dirección', 'Predio']);
