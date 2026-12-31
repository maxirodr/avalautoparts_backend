<?php

declare(strict_types=1);

use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Stock\Contracts\DesarmeDePiezas;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Enums\EstadoEstructura;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Enums\TipoEstructura;
use App\Modules\Stock\Domain\Models\Compactacion;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\Ordenes\Support\Mundo;
use Tests\Modules\Stock\Support\Compactables;
use Tests\Modules\Stock\Support\Partidos;

/* E2-STK-05 · §6.4 «Compactación y chatarra» · C.4 · D-079, D-150, D-308 · H-LOG-15/16/17, H-SUP-11. */

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    $this->marcar = fn (int $casoId, array $datos = []) => $this->postJson('/api/v1/stock/compactaciones/vehiculos/'.casoConId($casoId)->uuid, $datos);
    $this->retirar = fn (int $casoId) => $this->postJson('/api/v1/stock/compactaciones/'.Compactables::de($casoId)->uuid.'/retiro');
    $this->desarmada = function (int $casoId): App\Modules\Stock\Domain\Models\Pieza {
        $pieza = Mundo::pieza($casoId);
        app(DesarmeDePiezas::class)->desarmada($pieza->uuid, (string) Str::uuid7(), null);

        return $pieza->refresh();
    };
});

it('la lista de candidatos trae solo los vehículos dados de baja que siguen parados, con la cuenta de sus piezas', function (): void {
    Compactables::dadoDeBaja(1);
    Compactables::sinBaja(2);
    $puesta = Mundo::pieza(1);
    Mundo::ordenPedida($puesta);
    ($this->desarmada)(1);
    ($this->desarmada)(1)->forceFill(['estado_comercial' => EstadoComercialPieza::Vendida])->save();
    $falta = ($this->desarmada)(1);
    DB::table('faltantes')->insert(['uuid' => (string) Str::uuid7(), 'pieza_id' => $falta->id, 'origen' => 'registro', 'motivo' => 'No apareció en el conteo',
        'el_sistema_decia' => 'En el depósito', 'estado' => 'abierto', 'created_by' => usuarioConPermisos([])->id, 'created_at' => now(), 'updated_at' => now()]);
    actingAsRolInicial('Supervisión y dirección');

    $this->getJson('/api/v1/stock/compactaciones/candidatos')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rp', 95001)
        ->assertJsonPath('data.0.donde_esta', 'La Loma · T-1')
        ->assertJsonPath('data.0.piezas', ['cargadas' => 4, 'pedidas' => 1, 'vendidas' => 1, 'en_deposito' => 3, 'en_el_vehiculo' => 1, 'faltantes' => 1])
        ->assertJsonPath('data.0.controles.ordenes_abiertas', 1)
        ->assertJsonPath('data.0.controles.pide_autorizacion', true)
        ->assertJsonPath('data.0.compactacion', null);
});

it('el detalle muestra lo que sigue puesto pieza por pieza, con lo señado y lo pedido, y lo que falta', function (): void {
    Compactables::dadoDeBaja(1);
    $seniada = Mundo::pieza(1);
    $seniada->forceFill(['estado_comercial' => EstadoComercialPieza::Reservada])->save();
    $pedida = Mundo::pieza(1);
    Mundo::ordenPedida($pedida);
    actingAsRolInicial('Supervisión y dirección');

    $detalle = $this->getJson('/api/v1/stock/compactaciones/vehiculos/'.casoConId(1)->uuid)->assertOk()
        ->assertJsonPath('data.dado_de_baja', true)->assertJsonPath('data.partido', false)
        ->assertJsonCount(2, 'data.a_compactar.0.sigue_puesto')
        ->assertJsonPath('data.a_compactar.0.controles.piezas_comprometidas', 1)
        ->assertJsonPath('data.a_compactar.0.controles.ordenes_abiertas', 1)
        ->assertJsonCount(2, 'data.a_compactar.0.controles.pendientes')->json('data.a_compactar.0.sigue_puesto');

    expect(collect($detalle)->firstWhere('uuid', $seniada->uuid))->toMatchArray(['estado_comercial' => 'reservada', 'con_orden_abierta' => false])
        ->and(collect($detalle)->firstWhere('uuid', $pedida->uuid))->toMatchArray(['estado_comercial' => 'disponible', 'con_orden_abierta' => true]);
});

it('marcar listo para compactar no libera el lugar: el vehículo sigue ocupando su zona y su sector', function (): void {
    Compactables::dadoDeBaja(1);
    ($this->desarmada)(1);
    $quienSeLoLleva = usuarioConPermisos(['predio.cambiar_ubicacion']);
    actingAsRolInicial('Supervisión y dirección');

    ($this->marcar)(1)->assertOk()->assertJsonPath('data.estado', 'marcada')->assertJsonPath('data.ocupa_su_lugar', true);

    $vigente = UbicacionVehiculo::query()->vigentes()->where('caso_id', 1)->sole();
    expect($vigente->ubicacion_id)->toBe(ubicacion('La Loma')->id)
        ->and($vigente->sector_id)->not->toBeNull()
        ->and(Mundo::recibieron('vehiculo_para_compactar'))->toContain($quienSeLoLleva->id);
    $this->getJson('/api/v1/stock/compactaciones/candidatos')->assertJsonPath('data.0.compactacion.estado', 'marcada')
        ->assertJsonPath('data.0.donde_esta', 'La Loma · T-1');
});

it('marcarlo dos veces deja una sola marca', function (): void {
    Compactables::dadoDeBaja(1);
    actingAsRolInicial('Supervisión y dirección');

    $primera = ($this->marcar)(1)->assertOk()->json('data.uuid');
    $segunda = ($this->marcar)(1)->assertOk()->json('data.uuid');

    expect($segunda)->toBe($primera)->and(Compactacion::query()->count())->toBe(1);
});

it('solo se compacta un vehículo dado de baja', function (): void {
    Compactables::sinBaja(1);
    actingAsRolInicial('Supervisión y dirección');

    ($this->marcar)(1)->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_sin_baja');

    expect(Compactacion::query()->count())->toBe(0);
});

it('un 08 que no volvió a la baja, un caso complicado o uno anulado no se compactan', function (string $tipoCaso, array $cambios, string $regla): void {
    Compactables::dadoDeBaja(1, tipoCaso: $tipoCaso);
    casoConId(1)->forceFill($cambios)->save();
    actingAsRolInicial('Supervisión y dirección');

    ($this->marcar)(1)->assertUnprocessable()->assertJsonPath('errors.regla', $regla);
})->with([
    'caso complicado' => ['baja_04c', ['complicado' => true], 'caso_complicado'],
    'caso anulado' => ['baja_04c', ['estado' => 'anulado', 'anulado_at' => '2026-12-30 10:00:00', 'anulado_motivo' => 'Se cargó dos veces'], 'caso_anulado'],
    '08 que no volvió a la baja' => ['formulario_08', [], 'no_se_compacta'],
]);

it('con piezas todavía puestas pide confirmar y decir el motivo, que queda con quién lo marcó', function (): void {
    Compactables::dadoDeBaja(1);
    Mundo::pieza(1);
    $supervisor = actingAsRolInicial('Supervisión y dirección');

    ($this->marcar)(1)->assertUnprocessable()->assertJsonPath('errors.regla', 'falta_confirmar');
    ($this->marcar)(1, ['confirmada' => true])->assertUnprocessable()->assertJsonPath('errors.regla', 'falta_el_motivo');
    ($this->marcar)(1, ['confirmada' => true, 'motivo' => 'Lo que queda no se justifica comercialmente'])->assertOk()->assertJsonPath('data.estado', 'marcada');

    $marca = Compactables::de(1);
    expect($marca->motivo)->toBe('Lo que queda no se justifica comercialmente')
        ->and($marca->marcada_por)->toBe($supervisor->id)->and($marca->marcada_at)->not->toBeNull()->and($marca->piezas_puestas)->toBe(1);
});

it('compactar directo desde el patio o desde logística pide confirmación y motivo aunque no le quede nada puesto', function (string $desde): void {
    Compactables::dadoDeBaja(1);
    actingAsRolInicial('Supervisión y dirección');

    ($this->marcar)(1, ['desde' => $desde])->assertUnprocessable()->assertJsonPath('errors.regla', 'falta_confirmar');
    ($this->marcar)(1, ['desde' => $desde, 'confirmada' => true, 'motivo' => 'No se puede usar el galpón'])->assertOk()->assertJsonPath('data.via', $desde);
})->with(['patio', 'logistica']);

it('con el trámite de las piezas sin finalizar queda esperando a un superior, con la traza y el enlace al vehículo', function (): void {
    $caso = Compactables::dadoDeBaja(1, tipoCaso: 'baja_04d');
    $quienMarca = Mundo::como(usuarioConPermisos(['stock.compactar']));

    ($this->marcar)(1)->assertOk()->assertJsonPath('data.estado', 'esperando_autorizacion');

    $marca = Compactables::de(1);
    $pedido = Compactables::autorizacion($marca);
    expect($pedido->datos)->toMatchArray(['caso_uuid' => $caso->uuid, 'rp' => 95001, 'compactacion_uuid' => $marca->uuid])
        ->and($pedido->solicitada_por)->toBe($quienMarca->id)
        ->and($marca->marcada_at)->toBeNull();
    // Quien lo pidió no se lo autoriza a sí mismo, ni quien no tiene el casillero.
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}/aprobar")->assertForbidden();

    $superior = Mundo::como(usuarioConPermisos(['stock.autorizar_compactacion']));
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}/aprobar")->assertOk();

    $marca->refresh();
    expect($marca->estado)->toBe(EstadoCompactacion::Marcada)->and($marca->autorizacion_id)->toBe($pedido->id)
        ->and($marca->marcada_por)->toBe($quienMarca->id)
        ->and(DB::table('autorizaciones')->where('id', $pedido->id)->value('resuelta_por'))->toBe($superior->id);
});

it('si el superior no lo autoriza, la marca no vale y el vehículo se puede volver a pedir', function (): void {
    Compactables::dadoDeBaja(1, tipoCaso: 'baja_04d');
    Mundo::como(usuarioConPermisos(['stock.compactar']));
    ($this->marcar)(1)->assertOk();
    $primera = Compactables::de(1);
    Mundo::como(usuarioConPermisos(['stock.autorizar_compactacion']));

    $this->postJson('/api/v1/identidad/autorizaciones/'.Compactables::autorizacion($primera)->uuid.'/rechazar', ['motivo' => 'Esperemos al ente.'])->assertOk();

    expect($primera->refresh()->estado)->toBe(EstadoCompactacion::NoAutorizada)->and($primera->motivo_no_autorizada)->toBe('Esperemos al ente.');
    Mundo::como(usuarioConPermisos(['stock.compactar']));
    ($this->marcar)(1)->assertOk()->assertJsonPath('data.estado', 'esperando_autorizacion');
    expect(Compactables::de(1)->id)->not->toBe($primera->id);
});

it('una pieza señada o comprometida que sigue puesta pide la autorización de un superior', function (EstadoComercialPieza $estado): void {
    Compactables::dadoDeBaja(1);
    Mundo::pieza(1)->forceFill(['estado_comercial' => $estado])->save();
    actingAsRolInicial('Supervisión y dirección');

    ($this->marcar)(1, ['confirmada' => true, 'motivo' => 'No vale la pena desarmarlo'])->assertOk()->assertJsonPath('data.estado', 'esperando_autorizacion');

    expect(Compactables::de(1)->piezas_comprometidas)->toBe(1);
})->with([EstadoComercialPieza::Reservada, EstadoComercialPieza::Comprometida, EstadoComercialPieza::Vendida]);

it('una pieza señada que ya se sacó y está en el depósito no impide compactarlo', function (): void {
    Compactables::dadoDeBaja(1);
    ($this->desarmada)(1)->forceFill(['estado_comercial' => EstadoComercialPieza::Reservada])->save();
    actingAsRolInicial('Supervisión y dirección');

    ($this->marcar)(1)->assertOk()->assertJsonPath('data.estado', 'marcada');
});

it('una orden de desarme abierta sobre lo que sigue puesto pide la autorización de un superior', function (): void {
    Compactables::dadoDeBaja(1, 'Parque Industrial');
    $orden = Mundo::ordenPedida(Mundo::pieza(1));
    actingAsRolInicial('Supervisión y dirección');

    ($this->marcar)(1, ['confirmada' => true, 'motivo' => 'Se decidió compactarlo'])->assertOk()->assertJsonPath('data.estado', 'esperando_autorizacion');
    expect(Compactables::de(1)->ordenes_abiertas)->toBe(1)->and($orden->refresh()->estado->abierta())->toBeTrue();
});

it('el vehículo marcado sale de lo que se desarma: no se le pide otra pieza ni figura entre los más desarmados', function (): void {
    Compactables::dadoDeBaja(1, 'Parque Industrial');
    $puesta = Mundo::pieza(1);
    ($this->desarmada)(1);
    actingAsRolInicial('Supervisión y dirección');
    $this->getJson('/api/v1/ordenes/mas-desarmados')->assertOk()->assertJsonCount(1, 'data');

    ($this->marcar)(1, ['confirmada' => true, 'motivo' => 'No se justifica'])->assertOk()->assertJsonPath('data.estado', 'marcada');

    $this->getJson('/api/v1/ordenes/mas-desarmados')->assertOk()->assertJsonCount(0, 'data');
    Mundo::entra('Vendedor', 'Centro');
    Mundo::pedir($puesta)->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_para_compactar');
});

it('cuando se lo llevan el lugar queda libre y lo que seguía puesto se compacta con el vehículo', function (): void {
    Compactables::dadoDeBaja(1);
    $puesta = Mundo::pieza(1);
    $enDeposito = ($this->desarmada)(1);
    actingAsRolInicial('Supervisión y dirección');
    ($this->marcar)(1, ['confirmada' => true, 'motivo' => 'No se justifica'])->assertOk();
    $quienSeLoLleva = Mundo::como(usuarioConPermisos(['predio.cambiar_ubicacion']));

    ($this->retirar)(1)->assertOk()->assertJsonPath('data.estado', 'retirada')->assertJsonPath('data.lugar_liberado', 'La Loma · T-1')
        ->assertJsonPath('data.ocupa_su_lugar', false);

    $cerrada = UbicacionVehiculo::query()->where('caso_id', 1)->sole();
    expect($cerrada->retirado_at)->not->toBeNull()->and($cerrada->motivo_retiro)->toBe(MotivoUbicacion::Retiro)
        ->and($cerrada->retirado_por)->toBe($quienSeLoLleva->id)
        ->and($puesta->refresh()->situacion)->toBe(SituacionPieza::Compactada)
        ->and($enDeposito->refresh()->situacion)->toBe(SituacionPieza::Desarmada)
        ->and(PiezaHistorial::query()->where(['pieza_id' => $puesta->id, 'referencia_tipo' => 'compactacion'])->count())->toBe(1);

    // Repetirlo no cambia nada, y ya no es candidato.
    ($this->retirar)(1)->assertOk()->assertJsonPath('data.estado', 'retirada');
    expect(PiezaHistorial::query()->where(['pieza_id' => $puesta->id, 'referencia_tipo' => 'compactacion'])->count())->toBe(1);
    actingAsRolInicial('Supervisión y dirección');
    $this->getJson('/api/v1/stock/compactaciones/candidatos')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/stock/compactaciones?estado=retirada')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.rp', 95001);
});

it('no se registra el retiro de un vehículo que todavía espera la autorización', function (): void {
    Compactables::dadoDeBaja(1, tipoCaso: 'baja_04d');
    actingAsRolInicial('Supervisión y dirección');
    ($this->marcar)(1)->assertOk()->assertJsonPath('data.estado', 'esperando_autorizacion');

    ($this->retirar)(1)->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_sin_marcar');

    expect(UbicacionVehiculo::query()->vigentes()->where('caso_id', 1)->exists())->toBeTrue();
});

it('las órdenes que quedaban abiertas sobre lo compactado se cierran rechazadas con su motivo', function (): void {
    Compactables::dadoDeBaja(1, 'Parque Industrial');
    $orden = Mundo::ordenPedida(Mundo::pieza(1));
    $quienMarca = Mundo::como(usuarioConPermisos(['stock.compactar']));
    ($this->marcar)(1, ['confirmada' => true, 'motivo' => 'Se decidió compactarlo'])->assertOk();
    Mundo::como(usuarioConPermisos(['stock.autorizar_compactacion']));
    $this->postJson('/api/v1/identidad/autorizaciones/'.Compactables::autorizacion(Compactables::de(1))->uuid.'/aprobar')->assertOk();
    Mundo::como($quienMarca);

    ($this->retirar)(1)->assertOk();

    expect($orden->refresh()->estado)->toBe(EstadoOrden::Rechazada)
        ->and($orden->rechazo?->comentario)->toContain('se compactó')
        ->and($orden->rechazo?->corrige_stock)->toBeFalse();
});

it('el vehículo partido se compacta por parte: lo que está en el chasis se va con el chasis y la cabina sigue en su lugar', function (): void {
    Compactables::dadoDeBaja(1);
    casoConId(1)->vehiculo()->update(['tipo_vehiculo' => 'camioneta']);
    [$deLaCabina, $delChasis] = [Mundo::pieza(1), Mundo::pieza(1)];
    Partidos::partir(1, [$deLaCabina->uuid]);
    $chasis = Partidos::parte(1, TipoEstructura::Chasis);
    actingAsRolInicial('Supervisión y dirección');

    ($this->marcar)(1, ['confirmada' => true, 'motivo' => 'Entero'])->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_partido');
    $this->getJson('/api/v1/stock/compactaciones/candidatos')->assertOk()->assertJsonCount(2, 'data');
    ($this->marcar)(1, ['estructura' => $chasis->uuid, 'confirmada' => true, 'motivo' => 'El chasis no sirve'])->assertOk()->assertJsonPath('data.estado', 'marcada');
    ($this->retirar)(1)->assertOk();

    expect($delChasis->refresh()->situacion)->toBe(SituacionPieza::Compactada)
        ->and($deLaCabina->refresh()->situacion)->toBe(SituacionPieza::Puesta)
        ->and($chasis->refresh()->estado)->toBe(EstadoEstructura::Compactada)
        ->and(Partidos::parte(1, TipoEstructura::Cabina)->estado)->toBe(EstadoEstructura::Guardada)
        ->and(UbicacionVehiculo::query()->vigentes()->where('caso_id', 1)->pluck('parte')->all())->toBe(['cabina']);
    $this->getJson('/api/v1/stock/compactaciones/candidatos')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.parte', 'cabina');
});

it('la base no admite una marca con pendientes sin la autorización, ni una directa sin su motivo', function (array $cambios): void {
    Compactables::dadoDeBaja(1);
    $fila = ['uuid' => (string) Str::uuid7(), 'caso_id' => 1, 'estado' => 'marcada', 'via' => 'lista', 'confirmada' => false, 'dado_de_baja' => true,
        'tramite_finalizado' => true, 'piezas_puestas' => 0, 'piezas_comprometidas' => 0, 'ordenes_abiertas' => 0, 'marcada_at' => now(),
        'created_by' => usuarioConPermisos([])->id, 'created_at' => now(), 'updated_at' => now()];

    expect(fn () => DB::table('compactaciones')->insert([...$fila, ...$cambios]))->toThrow(QueryException::class);
})->with([
    'sin la baja' => [['dado_de_baja' => false]],
    'trámite sin finalizar' => [['tramite_finalizado' => false]],
    'piezas comprometidas' => [['piezas_comprometidas' => 1, 'piezas_puestas' => 1, 'confirmada' => true, 'motivo' => 'x']],
    'órdenes abiertas' => [['ordenes_abiertas' => 1]],
    'directa sin motivo' => [['via' => 'patio']],
    'con piezas puestas sin motivo' => [['piezas_puestas' => 2]],
]);

it('cada pantalla de la compactación se abre solo con su casillero', function (array $permisos, array $puede): void {
    Compactables::dadoDeBaja(1);
    Compactables::dadoDeBaja(2);
    actingAsRolInicial('Supervisión y dirección');
    ($this->marcar)(2)->assertOk();
    $marca = Compactables::de(2);
    Mundo::como(usuarioConPermisos($permisos));
    $caso = casoConId(1)->uuid;

    $respuestas = [
        'candidatos' => $this->getJson('/api/v1/stock/compactaciones/candidatos')->status(),
        'detalle' => $this->getJson("/api/v1/stock/compactaciones/vehiculos/{$caso}")->status(),
        'marcadas' => $this->getJson('/api/v1/stock/compactaciones')->status(),
        'marcar' => $this->postJson("/api/v1/stock/compactaciones/vehiculos/{$caso}")->status(),
        'retiro' => $this->postJson("/api/v1/stock/compactaciones/{$marca->uuid}/retiro")->status(),
    ];

    foreach ($respuestas as $pantalla => $estado) {
        expect($estado)->toBe(in_array($pantalla, $puede, true) ? 200 : 403, $pantalla);
    }
})->with([
    'quien marca' => [['stock.compactar'], ['candidatos', 'detalle', 'marcadas', 'marcar', 'retiro']],
    'quien autoriza' => [['stock.autorizar_compactacion'], ['candidatos', 'detalle', 'marcadas']],
    'quien se lo lleva' => [['predio.cambiar_ubicacion'], ['marcadas', 'retiro']],
    'quien solo usa la pantalla de logística' => [['casos.logistica'], []],
    'quien trabaja el depósito' => [['stock.deposito', 'stock.consultar_todo'], []],
]);

it('de arranque marca Supervisión y dirección, y no el rol completo de Depósito y logística', function (): void {
    Compactables::dadoDeBaja(1);
    actingAsRolInicial('Depósito y logística');
    ($this->marcar)(1)->assertForbidden();
    $this->getJson('/api/v1/stock/compactaciones/candidatos')->assertForbidden();

    actingAsRolInicial('Supervisión y dirección');
    ($this->marcar)(1)->assertOk();
});
