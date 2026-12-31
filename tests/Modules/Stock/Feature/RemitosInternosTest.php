<?php

declare(strict_types=1);

use App\Modules\Stock\Domain\Enums\EstadoRemito;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Faltante;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Stock\Domain\Models\RemitoInterno;
use App\Modules\Stock\Domain\Models\RemitoInternoLinea;
use App\Modules\Stock\Events\PiezaRecibidaEnDestino;
use App\Modules\Stock\Events\RemitoInternoGenerado;
use App\Modules\Tramites\Application\Services\MovimientosDeObleas;
use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\OrigenOblea;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Shared\Obleas\NumeroOblea;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Modules\Stock\Support\Deposito;
use Tests\Modules\Tramites\Support\Bajas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->ruta = ubicacion('Ruta');
    $this->centro = ubicacion('Centro');
    $this->estante = Deposito::en('Ruta', 'D-7');
    $this->armar = fn (Pieza ...$piezas) => $this->postJson('/api/v1/stock/remitos', [
        'uuid' => (string) Str::uuid7(), 'origen' => $this->ruta->uuid, 'destino' => $this->centro->uuid,
        'piezas' => array_map(fn (Pieza $p): string => $p->uuid, $piezas),
    ]);
    $this->despachar = fn (string $remito) => $this->postJson("/api/v1/stock/remitos/{$remito}/despacho");
    $this->enViaje = function (Pieza ...$piezas): string {
        $uuid = ($this->armar)(...$piezas)->assertCreated()->json('data.uuid');
        ($this->despachar)($uuid)->assertOk();

        return $uuid;
    };
    $this->confirmar = fn (string $remito, array $lineas) => $this->postJson("/api/v1/stock/remitos/{$remito}/recepcion", ['lineas' => $lineas]);
});

it('arma el remito sin número y al despacharlo lo genera solo, con el RP, la oblea, el estado y el estante de cada pieza, y las pone viajando', function (): void {
    $conOblea = Deposito::piezaEn($this->estante, 41, 94001);
    $sinDocumentacion = Deposito::piezaEn($this->estante, 42, 94002, conDocumentacion: false);
    $tramite = Bajas::finalizada(41);
    $movimientos = app(MovimientosDeObleas::class);
    $movimientos->asignar($movimientos->alta(NumeroOblea::parse('AB00000041'), TipoOblea::Definitiva, OrigenOblea::EmitidaPorBaja, ObleaEstado::Emitida, null, $tramite->id), $conOblea->id, $tramite->id, 41, null);
    $logistica = actingAsRolInicial('Depósito y logística');
    Event::fake([RemitoInternoGenerado::class]);

    $uuid = ($this->armar)($conOblea, $sinDocumentacion)->assertCreated()->assertJsonPath('data.numero', null)
        ->assertJsonPath('data.etiqueta', 'En preparación')->assertJsonPath('data.estado', 'armado')->assertJsonPath('data.piezas', 2)->json('data.uuid');
    expect($conOblea->refresh()->situacion)->toBe(SituacionPieza::EnEstanteria);

    ($this->despachar)($uuid)->assertOk()->assertJsonPath('data.numero', 1)->assertJsonPath('data.etiqueta', 'RI-0001')
        ->assertJsonPath('data.estado', 'despachado')->assertJsonPath('data.origen', 'Ruta')->assertJsonPath('data.destino', 'Centro')
        ->assertJsonPath('data.despacha', $logistica->name)
        ->assertJsonPath('data.lineas.0.rp', 94001)->assertJsonPath('data.lineas.0.identificacion', 'AB00000041')
        ->assertJsonPath('data.lineas.0.estado_conservacion', 'bueno')->assertJsonPath('data.lineas.0.origen_texto', 'Ruta · D-7')
        ->assertJsonPath('data.lineas.1.identificacion', 'RP 94002')->assertJsonPath('data.lineas.1.con_documentacion', false);

    expect($conOblea->refresh())->situacion->toBe(SituacionPieza::EnTransito)->estanteria_id->toBeNull()
        ->and(RemitoInternoLinea::query()->where('pieza_id', $conOblea->id)->sole())->oblea_numero->toBe('AB00000041')->origen_texto->toBe('Ruta · D-7')
        ->and(PiezaHistorial::query()->where(['pieza_id' => $conOblea->id, 'referencia_tipo' => 'remito_interno', 'created_by' => $logistica->id])->value('motivo'))
        ->toBe('Salió en el remito RI-0001 hacia Centro');
    Event::assertDispatched(RemitoInternoGenerado::class, fn (RemitoInternoGenerado $e): bool => $e->numero === 1 && $e->remitoUuid === $uuid);
});

it('numera sin huecos: el remito toma su número al despacharse, y el que se descarta o no llega a salir no gasta ninguno', function (): void {
    $piezas = array_map(fn (int $i): Pieza => Deposito::piezaEn($this->estante, 50 + $i, 95000 + $i), [1, 2, 3, 4]);
    actingAsRolInicial('Depósito y logística');

    $primero = ($this->armar)($piezas[0])->assertCreated()->json('data.uuid');
    $descartado = ($this->armar)($piezas[1])->assertCreated()->json('data.uuid');
    $fallido = ($this->armar)($piezas[2])->assertCreated()->json('data.uuid');
    $ultimo = ($this->armar)($piezas[3])->assertCreated()->json('data.uuid');
    expect(DB::table('secuencias')->where('nombre', 'remito_interno')->value('ultimo_valor'))->toBeNull();

    ($this->despachar)($primero)->assertOk()->assertJsonPath('data.numero', 1);
    ($this->despachar)($primero)->assertOk()->assertJsonPath('data.numero', 1);
    $this->deleteJson("/api/v1/stock/remitos/{$descartado}")->assertOk();
    // La pieza ya no está en el origen: el despacho se rechaza entero y el número vuelve.
    $piezas[2]->forceFill(['situacion' => SituacionPieza::Desarmada, 'estanteria_id' => null, 'ubicacion_id' => $this->centro->id])->save();
    ($this->despachar)($fallido)->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_no_esta_en_el_origen');
    ($this->despachar)($ultimo)->assertOk()->assertJsonPath('data.numero', 2);

    expect(RemitoInterno::query()->whereNotNull('numero')->orderBy('numero')->pluck('numero')->all())->toBe([1, 2])
        ->and((int) DB::table('secuencias')->where('nombre', 'remito_interno')->value('ultimo_valor'))->toBe(2)
        ->and(RemitoInterno::query()->where('uuid', $descartado)->exists())->toBeFalse()
        ->and(RemitoInterno::query()->where('uuid', $fallido)->sole())->numero->toBeNull()->estado->toBe(EstadoRemito::Armado)
        ->and($piezas[1]->refresh()->situacion)->toBe(SituacionPieza::EnEstanteria);
    $this->deleteJson("/api/v1/stock/remitos/{$primero}")->assertUnprocessable()->assertJsonPath('errors.regla', 'remito_ya_salio');
});

it('una pieza no puede estar en dos remitos a la vez: ni en otro en preparación ni en uno que viaja', function (): void {
    [$una, $otra] = [Deposito::piezaEn($this->estante, 61, 96001), Deposito::piezaEn($this->estante, 62, 96002)];
    actingAsRolInicial('Depósito y logística');

    $primero = ($this->armar)($una)->assertCreated()->json('data.uuid');
    ($this->armar)($una, $otra)->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_en_otro_remito');
    $segundo = ($this->armar)($otra)->assertCreated()->json('data.uuid');
    $this->putJson("/api/v1/stock/remitos/{$segundo}/piezas", ['piezas' => [$otra->uuid, $una->uuid]])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_en_otro_remito');
    $this->getJson("/api/v1/stock/remitos/piezas-para-mover?origen={$this->ruta->uuid}")->assertOk()->assertJsonCount(0, 'data');

    ($this->despachar)($primero)->assertOk();
    $this->putJson("/api/v1/stock/remitos/{$segundo}/piezas", ['piezas' => [$otra->uuid, $una->uuid]])->assertUnprocessable();
    $this->putJson("/api/v1/stock/remitos/{$primero}/piezas", ['piezas' => [$una->uuid]])->assertUnprocessable()->assertJsonPath('errors.regla', 'remito_ya_salio');

    expect(RemitoInternoLinea::query()->where('pieza_id', $una->id)->count())->toBe(1)
        ->and(RemitoInternoLinea::query()->where('pieza_id', $otra->id)->count())->toBe(1);
});

it('en destino se confirma pieza por pieza: sin decir de cada una si llegó, no se recibe; lo que llegó queda en el destino', function (): void {
    [$una, $otra] = [Deposito::piezaEn($this->estante, 63, 96003), Deposito::piezaEn($this->estante, 64, 96004)];
    $logistica = actingAsRolInicial('Depósito y logística');
    $remito = ($this->enViaje)($una, $otra);
    Event::fake([PiezaRecibidaEnDestino::class]);

    ($this->confirmar)($remito, [['pieza' => $una->uuid, 'llego' => true]])->assertUnprocessable()->assertJsonPath('errors.regla', 'faltan_piezas_por_confirmar');
    ($this->confirmar)($remito, [['pieza' => $una->uuid, 'llego' => true], ['pieza' => $otra->uuid, 'llego' => false]])->assertUnprocessable()->assertJsonValidationErrors('lineas.1.motivo');
    expect($una->refresh()->situacion)->toBe(SituacionPieza::EnTransito);

    ($this->confirmar)($remito, [['pieza' => $una->uuid, 'llego' => true], ['pieza' => $otra->uuid, 'llego' => true]])->assertOk()
        ->assertJsonPath('data.estado', 'recibido')->assertJsonPath('data.recibe', $logistica->name)->assertJsonPath('data.lineas.0.recibida', true);

    expect($una->refresh())->situacion->toBe(SituacionPieza::Desarmada)->ubicacion_id->toBe($this->centro->id)->recibida_por->toBe($logistica->id)
        ->and(PiezaHistorial::query()->where(['pieza_id' => $una->id, 'hacia' => 'desarmada', 'referencia_id' => $remito])->value('motivo'))->toBe('Llegó a Centro con el remito RI-0001')
        ->and(Faltante::query()->count())->toBe(0);
    Event::assertDispatchedTimes(PiezaRecibidaEnDestino::class, 2);
    Event::assertDispatched(PiezaRecibidaEnDestino::class, fn (PiezaRecibidaEnDestino $e): bool => $e->piezaUuid === $una->uuid && $e->ubicacionId === $this->centro->id);
    // Ya llegó: puede salir en otro remito, ahora desde Centro.
    $this->postJson('/api/v1/stock/remitos', ['uuid' => (string) Str::uuid7(), 'origen' => $this->centro->uuid, 'destino' => $this->ruta->uuid, 'piezas' => [$una->uuid]])->assertCreated();
});

it('lo que no llega va al control de faltantes con su motivo y quién lo cargó, y el remito queda con diferencias', function (): void {
    [$llega, $noLlega] = [Deposito::piezaEn($this->estante, 65, 96005), Deposito::piezaEn($this->estante, 66, 96006)];
    $logistica = actingAsRolInicial('Depósito y logística');
    $remito = ($this->enViaje)($llega, $noLlega);
    $lineas = [['pieza' => $llega->uuid, 'llego' => true], ['pieza' => $noLlega->uuid, 'llego' => false, 'motivo' => 'No estaba en la camioneta']];

    ($this->confirmar)($remito, $lineas)->assertOk()->assertJsonPath('data.estado', 'con_diferencias')
        ->assertJsonPath('data.lineas.1.recibida', false)->assertJsonPath('data.lineas.1.diferencia_motivo', 'No estaba en la camioneta');
    // El doble clic no carga la diferencia dos veces; una confirmación distinta sobre lo ya recibido se rechaza.
    ($this->confirmar)($remito, $lineas)->assertOk();
    ($this->confirmar)($remito, [['pieza' => $llega->uuid, 'llego' => true], ['pieza' => $noLlega->uuid, 'llego' => true]])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'remito_ya_recibido');

    $faltante = Faltante::query()->sole();
    expect($faltante)->pieza_id->toBe($noLlega->id)->origen->value->toBe('remito')->estado->value->toBe('abierto')->created_by->toBe($logistica->id)
        ->motivo->toBe('No llegó con el remito RI-0001: No estaba en la camioneta')->el_sistema_decia->toBe('Viajando a Centro (RI-0001)')
        ->and($noLlega->refresh()->situacion)->toBe(SituacionPieza::EnTransito)
        ->and($llega->refresh()->ubicacion_id)->toBe($this->centro->id)
        ->and(PiezaHistorial::query()->where(['pieza_id' => $noLlega->id, 'maquina' => 'faltante'])->count())->toBe(1);
});

it('no arma un remito con piezas que no están en el origen, vendidas o hacia el mismo lugar, ni recibe uno que no salió', function (): void {
    $enRuta = Deposito::piezaEn($this->estante, 67, 96007);
    $enCentro = Deposito::piezaEn(Deposito::en('Centro', 'C-5'), 68, 96008);
    $vendida = Deposito::piezaEn($this->estante, 69, 96009);
    $vendida->forceFill(['estado_comercial' => 'vendida'])->save();
    actingAsRolInicial('Depósito y logística');

    ($this->armar)($enCentro)->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_no_esta_en_el_origen');
    ($this->armar)($vendida)->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_no_esta_en_el_origen');
    $this->postJson('/api/v1/stock/remitos', ['uuid' => (string) Str::uuid7(), 'origen' => $this->ruta->uuid, 'destino' => $this->ruta->uuid, 'piezas' => [$enRuta->uuid]])
        ->assertUnprocessable()->assertJsonValidationErrors('destino');
    $this->postJson('/api/v1/stock/remitos', ['uuid' => (string) Str::uuid7(), 'origen' => (string) Str::uuid7(), 'destino' => $this->centro->uuid, 'piezas' => [$enRuta->uuid]])->assertNotFound();
    $armado = ($this->armar)($enRuta)->assertCreated()->json('data.uuid');
    ($this->confirmar)($armado, [['pieza' => $enRuta->uuid, 'llego' => true]])->assertUnprocessable()->assertJsonPath('errors.regla', 'remito_no_esta_viajando');
    $this->getJson('/api/v1/stock/remitos/'.Str::uuid7())->assertNotFound();

    expect(RemitoInterno::query()->count())->toBe(1);
});

it('repetir el armado con el mismo uuid no crea otro remito, y la lista separa los que salen de los que llegan', function (): void {
    [$una, $otra] = [Deposito::piezaEn($this->estante, 70, 96010), Deposito::piezaEn($this->estante, 71, 96011)];
    actingAsRolInicial('Depósito y logística');
    $datos = ['uuid' => (string) Str::uuid7(), 'origen' => $this->ruta->uuid, 'destino' => $this->centro->uuid, 'piezas' => [$una->uuid]];

    $this->postJson('/api/v1/stock/remitos', $datos)->assertCreated();
    $this->postJson('/api/v1/stock/remitos', $datos)->assertCreated()->assertJsonPath('data.uuid', $datos['uuid']);
    expect(RemitoInterno::query()->count())->toBe(1);

    $this->getJson("/api/v1/stock/remitos/piezas-para-mover?origen={$this->ruta->uuid}&rp=96011")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $otra->uuid);
    $this->getJson("/api/v1/stock/remitos?direccion=salen&ubicacion={$this->ruta->uuid}")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.estado', 'armado');
    // En destino no se ve hasta que sale.
    $this->getJson("/api/v1/stock/remitos?direccion=llegan&ubicacion={$this->centro->uuid}")->assertOk()->assertJsonCount(0, 'data');
    ($this->despachar)($datos['uuid'])->assertOk();
    $this->getJson("/api/v1/stock/remitos?direccion=llegan&ubicacion={$this->centro->uuid}")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.etiqueta', 'RI-0001');
    $this->getJson('/api/v1/stock/remitos/opciones')->assertOk()->assertJsonFragment(['uuid' => $this->centro->uuid, 'nombre' => 'Centro']);
});

it('mover y recibir van por permisos distintos: quien solo recibe no despacha y quien solo mueve no confirma la llegada', function (): void {
    $pieza = Deposito::piezaEn($this->estante, 72, 96012);
    actingAsWithPermissions(['stock.mover']);
    $remito = ($this->enViaje)($pieza);
    ($this->confirmar)($remito, [['pieza' => $pieza->uuid, 'llego' => true]])->assertForbidden();

    actingAsWithPermissions(['stock.recibir_movimiento']);
    ($this->armar)($pieza)->assertForbidden();
    ($this->despachar)($remito)->assertForbidden();
    $this->getJson("/api/v1/stock/remitos/piezas-para-mover?origen={$this->ruta->uuid}")->assertForbidden();
    $this->getJson("/api/v1/stock/remitos/{$remito}")->assertOk();
    ($this->confirmar)($remito, [['pieza' => $pieza->uuid, 'llego' => true]])->assertOk();
});

it('quien no mueve mercadería no arma, no despacha ni recibe remitos', function (string $rol): void {
    $pieza = Deposito::piezaEn($this->estante, 73, 96013);
    $remito = RemitoInterno::query()->create(['origen_ubicacion_id' => $this->ruta->id, 'destino_ubicacion_id' => $this->centro->id, 'estado' => 'armado']);
    actingAsRolInicial($rol);

    ($this->armar)($pieza)->assertForbidden();
    $this->putJson("/api/v1/stock/remitos/{$remito->uuid}/piezas", ['piezas' => [$pieza->uuid]])->assertForbidden();
    ($this->despachar)($remito->uuid)->assertForbidden();
    $this->deleteJson("/api/v1/stock/remitos/{$remito->uuid}")->assertForbidden();
    ($this->confirmar)($remito->uuid, [['pieza' => $pieza->uuid, 'llego' => true]])->assertForbidden();
    $this->getJson('/api/v1/stock/remitos')->assertStatus($rol === 'Solo lectura' ? 200 : 403);
    expect($pieza->refresh()->situacion)->toBe(SituacionPieza::EnEstanteria);
})->with(['Vendedor', 'Predio', 'Buscador', 'Administración', 'Supervisión y dirección', 'Solo lectura']);
