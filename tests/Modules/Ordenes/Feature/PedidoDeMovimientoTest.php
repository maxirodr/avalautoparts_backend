<?php

declare(strict_types=1);

use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoPedidoMovimiento;
use App\Modules\Ordenes\Domain\Models\PedidoMovimiento;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Tests\Modules\Ordenes\Support\Mundo;

/* E2-ORD-07 · §6.5 «la orden genera sola el pedido de movimiento al equipo de grúas, con su estado y su responsable» · H-LOG-12. */

const MOTOR = '0060';

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
});

it('la orden que espera el auto genera sola el pedido a las grúas: pendiente, sin responsable y con aviso a quienes mueven vehículos', function (): void {
    $chofer = usuarioConRolInicial('Depósito y logística');
    Mundo::vehiculoEn(1, 'La Loma');
    $orden = Mundo::ordenPedida(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES));

    $pedido = PedidoMovimiento::query()->sole();
    expect($orden->estado)->toBe(EstadoOrden::EsperandoAuto)
        ->and($pedido->estado)->toBe(EstadoPedidoMovimiento::Pendiente)
        ->and($pedido->caso_id)->toBe($orden->caso_id)
        ->and($pedido->area->value)->toBe('interior')
        ->and($pedido->origen_ubicacion_id)->toBe(ubicacion('La Loma')->id)
        ->and($pedido->responsable_id)->toBeNull()
        ->and(Mundo::recibieron('pedido_movimiento'))->toContain($chofer->id)
        ->and(Aviso::query()->where('tipo', 'pedido_movimiento')->count())->toBe(1);

    Mundo::como($chofer, 'La Loma');
    $this->getJson('/api/v1/ordenes/movimientos')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.uuid', $pedido->uuid)
        ->assertJsonPath('data.0.estado', 'pendiente')
        ->assertJsonPath('data.0.estado_etiqueta', 'Pendiente')
        ->assertJsonPath('data.0.vehiculo.rp', 95001)
        ->assertJsonPath('data.0.origen', 'La Loma')
        ->assertJsonPath('data.0.destino.area', 'interior')
        ->assertJsonPath('data.0.destino.ubicaciones.0.nombre', 'Parque Industrial')
        ->assertJsonPath('data.0.ordenes_esperando', 1)
        ->assertJsonPath('data.0.responsable', null)
        ->assertJsonPath('data.0.se_puede_tomar', true);
});

it('la orden que sale directo al predio no pide ningún movimiento', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    Mundo::ordenPedida(Mundo::pieza(1));

    expect(PedidoMovimiento::query()->count())->toBe(0)->and(Aviso::query()->where('tipo', 'pedido_movimiento')->count())->toBe(0);
});

it('hay un solo pedido abierto por vehículo y destino aunque lo esperen varias órdenes, y uno por cada destino distinto', function (): void {
    usuarioConRolInicial('Depósito y logística');
    Mundo::vehiculoEn(1, 'Garrafas');
    Mundo::ordenPedida(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES));
    Mundo::ordenPedida(Mundo::pieza(1, codigo: MOTOR));
    expect(PedidoMovimiento::query()->count())->toBe(1);

    // En Garrafas tampoco se desarma exterior: la pieza sencilla pide llevarlo a otro destino.
    Mundo::ordenPedida(Mundo::pieza(1));
    expect(PedidoMovimiento::query()->orderBy('id')->pluck('area')->map->value->all())->toBe(['interior', 'exterior'])
        ->and(Aviso::query()->where('tipo', 'pedido_movimiento')->count())->toBe(2);

    Mundo::entra('Depósito y logística', 'Garrafas');
    $this->getJson('/api/v1/ordenes/movimientos')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.ordenes_esperando', 2);
});

it('la base no deja dos pedidos abiertos para el mismo vehículo y destino aunque se salteen las reglas', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    Mundo::ordenPedida(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES));

    $copia = PedidoMovimiento::query()->sole()->replicate(['abierto_clave'])->forceFill(['uuid' => (string) Str::uuid7()]);

    expect(fn () => $copia->save())->toThrow(UniqueConstraintViolationException::class);
});

it('quien mueve vehículos toma el pedido y queda como responsable; tomarlo de nuevo no cambia nada y otro ya no lo toma', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    Mundo::ordenPedida(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES));
    $pedido = PedidoMovimiento::query()->sole();

    $chofer = Mundo::entra('Depósito y logística', 'La Loma');
    $this->postJson("/api/v1/ordenes/movimientos/{$pedido->uuid}/tomar")->assertOk()
        ->assertJsonPath('data.estado', 'tomado')->assertJsonPath('data.responsable.uuid', $chofer->uuid)
        ->assertJsonPath('data.es_mio', true)->assertJsonPath('data.se_puede_tomar', false);
    $tomadoAt = $pedido->refresh()->tomado_at;
    $this->postJson("/api/v1/ordenes/movimientos/{$pedido->uuid}/tomar")->assertOk()->assertJsonPath('data.estado', 'tomado');
    expect($pedido->refresh()->tomado_at->equalTo($tomadoAt))->toBeTrue()->and($pedido->responsable_id)->toBe($chofer->id);

    Mundo::entra('Depósito y logística', 'La Loma');
    $this->postJson("/api/v1/ordenes/movimientos/{$pedido->uuid}/tomar")->assertUnprocessable()->assertJsonPath('errors.regla', 'pedido_ya_tomado');
    expect($pedido->refresh()->responsable_id)->toBe($chofer->id);
});

it('el vendedor ve en su orden por qué no avanza: el pedido a las grúas con su estado y su responsable', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $vendedor = usuarioConRolInicial('Vendedor');
    $orden = Mundo::ordenPedida(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES), $vendedor);
    $pedido = PedidoMovimiento::query()->sole();

    $this->getJson("/api/v1/ordenes/{$orden->uuid}")->assertOk()
        ->assertJsonPath('data.movimiento.uuid', $pedido->uuid)->assertJsonPath('data.movimiento.estado', 'pendiente')
        ->assertJsonPath('data.movimiento.responsable', null);

    $chofer = Mundo::entra('Depósito y logística', 'La Loma');
    $this->postJson("/api/v1/ordenes/movimientos/{$pedido->uuid}/tomar")->assertOk();

    Mundo::como($vendedor, 'Centro');
    $this->getJson("/api/v1/ordenes/{$orden->uuid}")->assertOk()
        ->assertJsonPath('data.movimiento.estado', 'tomado')->assertJsonPath('data.movimiento.estado_etiqueta', 'Tomado')
        ->assertJsonPath('data.movimiento.responsable.nombre', $chofer->name);
});

it('cuando el vehículo llega adonde se hace ese desarme el pedido se cumple solo y las órdenes vuelven a pedida', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $caja = Mundo::ordenPedida(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES));
    $motor = Mundo::ordenPedida(Mundo::pieza(1, codigo: MOTOR));
    $pedido = PedidoMovimiento::query()->sole();
    $chofer = Mundo::entra('Depósito y logística', 'La Loma');
    $this->postJson("/api/v1/ordenes/movimientos/{$pedido->uuid}/tomar")->assertOk();

    // «Dejar en destino» es el cambio de ubicación de Predio.
    Mundo::vehiculoEn(1, 'Parque Industrial');

    expect($pedido->refresh()->estado)->toBe(EstadoPedidoMovimiento::Cumplido)
        ->and($pedido->destino_ubicacion_id)->toBe(ubicacion('Parque Industrial')->id)
        ->and($pedido->responsable_id)->toBe($chofer->id)
        ->and($pedido->cerrado_at)->not->toBeNull()
        ->and($caja->refresh()->estado)->toBe(EstadoOrden::Pedida)
        ->and($motor->refresh()->estado)->toBe(EstadoOrden::Pedida);

    $this->getJson('/api/v1/ordenes/movimientos')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/ordenes/movimientos?estado=cerrados')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.estado', 'cumplido')->assertJsonPath('data.0.destino.llego_a', 'Parque Industrial');
    $this->postJson("/api/v1/ordenes/movimientos/{$pedido->uuid}/tomar")->assertUnprocessable()->assertJsonPath('errors.regla', 'pedido_cerrado');
});

it('si lo llevan a otro lugar donde tampoco se desarma, el pedido sigue abierto; y si vuelve a irse, se pide de nuevo', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $orden = Mundo::ordenPedida(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES));

    Mundo::vehiculoEn(1, 'Garrafas');
    expect(PedidoMovimiento::query()->sole()->estado)->toBe(EstadoPedidoMovimiento::Pendiente);

    Mundo::vehiculoEn(1, 'Parque Industrial');
    Mundo::vehiculoEn(1, 'La Loma');
    expect($orden->refresh()->estado)->toBe(EstadoOrden::EsperandoAuto)
        ->and(PedidoMovimiento::query()->orderBy('id')->pluck('estado')->map->value->all())->toBe(['cumplido', 'pendiente']);
});

it('si ya ninguna orden espera el vehículo, el pedido se cierra solo porque no hace falta', function (): void {
    Mundo::parametro(OrdenesParametro::RechazoRequiereTomar, false);
    Mundo::vehiculoEn(1, 'La Loma');
    $orden = Mundo::ordenPedida(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES));

    Mundo::entra('Predio', 'La Loma');
    $this->postJson("/api/v1/ordenes/{$orden->uuid}/rechazar", ['motivo' => 'no_era'])->assertOk();

    $pedido = PedidoMovimiento::query()->sole();
    expect($pedido->estado)->toBe(EstadoPedidoMovimiento::Cancelado)->and($pedido->destino_ubicacion_id)->toBeNull();
});

it('la pieza con el trámite sin finalizar pide el movimiento recién cuando el supervisor autoriza el desarme', function (): void {
    Mundo::vehiculoEn(2, 'Garrafas');
    $orden = Mundo::ordenPedida(Mundo::pieza(2, conDocumentacion: true));
    expect(PedidoMovimiento::query()->count())->toBe(0);

    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->postJson('/api/v1/identidad/autorizaciones/'.Mundo::autorizacion($orden, 'desarme_tramite_sin_finalizar')->uuid.'/aprobar')->assertOk();

    expect($orden->refresh()->estado)->toBe(EstadoOrden::EsperandoAuto)
        ->and(PedidoMovimiento::query()->sole()->estado)->toBe(EstadoPedidoMovimiento::Pendiente);
});

it('los pedidos a las grúas los toma quien mueve vehículos; supervisión los ve y el vendedor no entra', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    Mundo::ordenPedida(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES));
    $pedido = PedidoMovimiento::query()->sole();

    $this->getJson('/api/v1/ordenes/movimientos')->assertForbidden();
    $this->postJson("/api/v1/ordenes/movimientos/{$pedido->uuid}/tomar")->assertForbidden();

    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->getJson('/api/v1/ordenes/movimientos')->assertOk()->assertJsonCount(1, 'data');
    $this->postJson("/api/v1/ordenes/movimientos/{$pedido->uuid}/tomar")->assertForbidden();

    Mundo::entra('Predio', 'La Loma');
    $this->getJson('/api/v1/ordenes/movimientos')->assertForbidden();

    Mundo::como(usuarioConPermisos(['ordenes.mover_vehiculo']), 'La Loma');
    $this->postJson('/api/v1/ordenes/movimientos/'.Str::uuid7().'/tomar')->assertNotFound();
    $this->postJson("/api/v1/ordenes/movimientos/{$pedido->uuid}/tomar")->assertOk();
    expect($pedido->refresh()->estado)->toBe(EstadoPedidoMovimiento::Tomado);
});
