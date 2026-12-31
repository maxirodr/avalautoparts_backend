<?php

declare(strict_types=1);

use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->ruta = ubicacion('Ruta');
    DB::table('ubicaciones_funciones')->insert(['ubicacion_id' => $this->ruta->id, 'funcion' => 'guarda_autopartes']);
    $this->estante = Estanteria::query()->create(['ubicacion_id' => $this->ruta->id, 'nombre' => 'F-2', 'tipo' => 'estanteria', 'activo' => true]);
    $this->caso = casoConId(31, 93001);
    $this->butaca = PiezaCatalogo::factory()->create(['descripcion' => 'BUTACA DE PRUEBA']);
    $this->optica = PiezaCatalogo::factory()->create(['descripcion' => 'OPTICA DE PRUEBA']);
    pedirPieza(31, $this->optica->uuid, recuperable: true);
    $this->alta = fn (array $datos = [], ?string $deposito = null) => $this->postJson('/api/v1/stock/deposito/'.($deposito ?? $this->ruta->uuid).'/piezas', [
        'uuid' => (string) Str::uuid7(), 'rp' => 93001, 'pieza_catalogo' => $this->butaca->uuid, 'estado_conservacion' => 'bueno', ...$datos,
    ]);
});

it('da de alta una pieza sin documentación identificada por el RP del vehículo, con su estado y su estantería', function (): void {
    $deposito = actingAsRolInicial('Depósito y logística');

    $uuid = ($this->alta)(['estanteria' => $this->estante->uuid, 'observacion' => 'Tapizado sano'])->assertCreated()
        ->assertJsonPath('data.con_documentacion', false)->assertJsonPath('data.identificacion', 'RP 93001')
        ->assertJsonPath('data.donde', 'Ruta · F-2')->json('data.uuid');

    $pieza = Pieza::query()->where('uuid', $uuid)->sole();
    expect($pieza)->caso_id->toBe(31)->rp->toBe(93001)->con_documentacion->toBeFalse()->origen->toBe(OrigenPieza::AltaManual)
        ->habilitacion->toBe(HabilitacionPieza::NoAplica)->confirmacion->toBe(ConfirmacionPieza::Confirmada)
        ->situacion->toBe(SituacionPieza::EnEstanteria)->estanteria_id->toBe($this->estante->id)->ubicacion_id->toBe($this->ruta->id)
        ->estado_conservacion->value->toBe('bueno')->observacion->toBe('Tapizado sano')
        ->stockeada_por->toBe($deposito->id)->recibida_por->toBe($deposito->id)
        ->and(PiezaHistorial::query()->where(['pieza_id' => $pieza->id, 'maquina' => 'alta', 'created_by' => $deposito->id])->value('motivo'))->toBe('Alta en el depósito')
        ->and(MostradorPieza::query()->where('pieza_id', $pieza->id)->exists())->toBeTrue();
});

it('la pieza que administración pidió como recuperable nace con documentación y pendiente de habilitación; sin estantería queda por ubicar', function (): void {
    actingAsRolInicial('Depósito y logística');

    $uuid = ($this->alta)(['pieza_catalogo' => $this->optica->uuid])->assertCreated()->assertJsonPath('data.con_documentacion', true)
        ->assertJsonPath('data.situacion', 'desarmada')->json('data.uuid');

    expect(Pieza::query()->where('uuid', $uuid)->sole())->habilitacion->toBe(HabilitacionPieza::Pendiente)->estanteria_id->toBeNull();
    $this->getJson("/api/v1/stock/deposito/{$this->ruta->uuid}/por-ubicar")->assertOk()->assertJsonPath('data.0.uuid', $uuid);
});

it('repetir la misma alta no carga la pieza dos veces', function (): void {
    actingAsRolInicial('Depósito y logística');
    $uuid = (string) Str::uuid7();

    ($this->alta)(['uuid' => $uuid])->assertCreated();
    ($this->alta)(['uuid' => $uuid])->assertCreated()->assertJsonPath('data.uuid', $uuid);

    expect(Pieza::query()->count())->toBe(1)->and(PiezaHistorial::query()->count())->toBe(1);
});

it('no carga otra vez la pieza con documentación que el vehículo ya tiene en el stock; la sin documentación sí se repite', function (): void {
    actingAsRolInicial('Depósito y logística');

    ($this->alta)(['pieza_catalogo' => $this->optica->uuid])->assertCreated();
    ($this->alta)(['pieza_catalogo' => $this->optica->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_ya_en_stock');
    ($this->alta)()->assertCreated();
    ($this->alta)()->assertCreated();

    expect(Pieza::query()->where('caso_id', 31)->count())->toBe(3);
});

it('no da de alta piezas de un vehículo que no se desarma, sin RP conocido, fuera de un depósito ni en la estantería de otro', function (): void {
    casoConId(32, 93002, complicado: true);
    casoConId(33, 93003, tipoCaso: 'formulario_08');
    DB::table('ubicaciones_funciones')->insert(['ubicacion_id' => ubicacion('Centro')->id, 'funcion' => 'guarda_autopartes']);
    $ajena = Estanteria::query()->create(['ubicacion_id' => ubicacion('Centro')->id, 'nombre' => 'C-1', 'tipo' => 'estanteria', 'activo' => true]);
    actingAsRolInicial('Depósito y logística');

    ($this->alta)(['rp' => 93002])->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_no_se_desarma');
    ($this->alta)(['rp' => 93003])->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_no_se_desarma');
    ($this->alta)(['rp' => 99999])->assertUnprocessable()->assertJsonValidationErrors('rp');
    ($this->alta)(['pieza_catalogo' => (string) Str::uuid7()])->assertUnprocessable()->assertJsonValidationErrors('pieza_catalogo');
    ($this->alta)(['estado_conservacion' => null])->assertUnprocessable()->assertJsonValidationErrors('estado_conservacion');
    ($this->alta)(['estanteria' => $ajena->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'estanteria_de_otro_deposito');
    ($this->alta)([], ubicacion('La Loma')->uuid)->assertUnprocessable()->assertJsonPath('errors.regla', 'no_es_deposito');
    ($this->alta)([], (string) Str::uuid7())->assertNotFound();

    expect(Pieza::query()->count())->toBe(0);
});

it('las opciones del alta traen el vehículo, las piezas del catálogo con cuáles llevan documentación y la escala de estado', function (): void {
    actingAsRolInicial('Depósito y logística');
    ($this->alta)()->assertCreated();

    $opciones = $this->getJson('/api/v1/stock/deposito/alta/opciones?rp=93001')->assertOk()
        ->assertJsonPath('data.rp', 93001)->assertJsonPath('data.caso_uuid', $this->caso->uuid)->assertJsonCount(4, 'data.estados')->json('data.piezas');
    $porUuid = collect($opciones)->keyBy('uuid');

    expect($porUuid[$this->optica->uuid])->toMatchArray(['nombre' => 'OPTICA DE PRUEBA', 'con_documentacion' => true, 'en_stock' => 0])
        ->and($porUuid[$this->butaca->uuid])->toMatchArray(['con_documentacion' => false, 'en_stock' => 1]);
    $this->getJson('/api/v1/stock/deposito/alta/opciones?rp=99999')->assertUnprocessable()->assertJsonValidationErrors('rp');
});

it('solo quien trabaja en el depósito da de alta piezas', function (string $rol): void {
    actingAsRolInicial($rol);

    ($this->alta)()->assertForbidden();
    $this->getJson('/api/v1/stock/deposito/alta/opciones?rp=93001')->assertForbidden();
    expect(Pieza::query()->count())->toBe(0);
})->with(['Predio', 'Vendedor', 'Buscador', 'Supervisión y dirección', 'Administración']);
