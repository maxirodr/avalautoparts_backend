<?php

declare(strict_types=1);

use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoPedidoMovimiento;
use App\Modules\Ordenes\Domain\Models\PedidoMovimiento;
use App\Modules\Stock\Application\Actions\CambiarGrupoDePiezaAction;
use App\Modules\Stock\Application\Actions\UbicarEstructuraAction;
use App\Modules\Stock\Domain\Enums\TipoEstructura;
use Tests\Modules\Ordenes\Support\Mundo;
use Tests\Modules\Stock\Support\Partidos;

/* E2-STK-06 + E2-ORD-02/07 · §6.4 «cada una tiene su propia ubicación» (D-281) · §6.5 «si el vehículo se mueve, la orden lo sigue». */

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    // Una camioneta partida en La Loma: la cabina se queda y el chasis se va a Garrafas, donde no se desarma nada.
    Mundo::vehiculoEn(1, 'La Loma');
    casoConId(1)->vehiculo()->update(['tipo_vehiculo' => 'camioneta']);
    $this->deLaCabina = Mundo::pieza(1);
    $this->delChasis = Mundo::pieza(1);
    Partidos::partir(1, [$this->deLaCabina->uuid]);
    $sectores = [];
    $this->mover = function (TipoEstructura $parte, string $predio) use (&$sectores): void {
        $sector = $sectores[$predio] ??= sectorDePrueba(letra: 'P', numero: 1, tope: 50, topeZona: 50, predio: $predio);
        app(UbicarEstructuraAction::class)->enSector(Partidos::parte(1, $parte), $sector->uuid, usuarioConPermisos([])->id);
    };
    ($this->mover)(TipoEstructura::Chasis, 'Garrafas');
});

it('la orden de una pieza del chasis va adonde está el chasis, no adonde está la cabina', function (): void {
    $orden = Mundo::ordenPedida($this->delChasis);

    expect($orden->ubicacion_id)->toBe(ubicacion('Garrafas')->id)
        ->and($orden->estructura_id)->toBe(Partidos::parte(1, TipoEstructura::Chasis)->id)
        ->and($orden->estado)->toBe(EstadoOrden::EsperandoAuto);

    $this->getJson("/api/v1/ordenes/{$orden->uuid}")->assertOk()
        ->assertJsonPath('data.ubicacion', 'Garrafas')
        ->assertJsonPath('data.parte', 'chasis')
        ->assertJsonPath('data.vehiculo.donde_esta', 'Garrafas · P-1');
});

it('la orden de una pieza de la cabina sale directo en el predio de la cabina, aunque el chasis esté en otro lado', function (): void {
    $orden = Mundo::ordenPedida($this->deLaCabina);

    expect($orden->ubicacion_id)->toBe(ubicacion('La Loma')->id)
        ->and($orden->estructura_id)->toBe(Partidos::parte(1, TipoEstructura::Cabina)->id)
        ->and($orden->estado)->toBe(EstadoOrden::Pedida)
        ->and(PedidoMovimiento::query()->count())->toBe(0);
});

it('el pedido a las grúas es por la parte que tiene la pieza: sale del lugar del chasis y dice que es el chasis', function (): void {
    Mundo::ordenPedida($this->delChasis);

    $pedido = PedidoMovimiento::query()->sole();
    expect($pedido->origen_ubicacion_id)->toBe(ubicacion('Garrafas')->id)
        ->and($pedido->estructura_id)->toBe(Partidos::parte(1, TipoEstructura::Chasis)->id);

    Mundo::entra('Depósito y logística', 'Garrafas');
    $this->getJson('/api/v1/ordenes/movimientos')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.parte', 'chasis')
        ->assertJsonPath('data.0.origen', 'Garrafas')
        ->assertJsonPath('data.0.vehiculo.donde_esta', 'Garrafas · P-1')
        ->assertJsonPath('data.0.ordenes_esperando', 1);
});

it('la orden sigue a su parte: al llegar el chasis adonde se desarma sale sola y el pedido se cierra; mover la cabina no la toca', function (): void {
    $orden = Mundo::ordenPedida($this->delChasis);

    ($this->mover)(TipoEstructura::Cabina, 'Parque Industrial');
    expect($orden->refresh()->estado)->toBe(EstadoOrden::EsperandoAuto)
        ->and($orden->ubicacion_id)->toBe(ubicacion('Garrafas')->id)
        ->and(PedidoMovimiento::query()->sole()->estado)->toBe(EstadoPedidoMovimiento::Pendiente);

    ($this->mover)(TipoEstructura::Chasis, 'Parque Industrial');
    expect($orden->refresh()->estado)->toBe(EstadoOrden::Pedida)
        ->and($orden->ubicacion_id)->toBe(ubicacion('Parque Industrial')->id)
        ->and(PedidoMovimiento::query()->sole()->estado)->toBe(EstadoPedidoMovimiento::Cumplido);
});

it('si el chasis y la cabina esperan los dos, hay un pedido a las grúas por cada parte', function (): void {
    ($this->mover)(TipoEstructura::Cabina, 'Garrafas');
    Mundo::ordenPedida($this->delChasis);
    Mundo::ordenPedida($this->deLaCabina);

    expect(PedidoMovimiento::query()->orderBy('id')->pluck('estructura_id')->all())
        ->toBe([Partidos::parte(1, TipoEstructura::Chasis)->id, Partidos::parte(1, TipoEstructura::Cabina)->id]);
});

it('si la pieza se anota en la otra parte, la orden se va con ella y el pedido que ya no hace falta se cierra', function (): void {
    $orden = Mundo::ordenPedida($this->delChasis);

    app(CambiarGrupoDePiezaAction::class)->execute($this->delChasis, TipoEstructura::Cabina, usuarioConPermisos([])->id);

    expect($orden->refresh()->estado)->toBe(EstadoOrden::Pedida)
        ->and($orden->ubicacion_id)->toBe(ubicacion('La Loma')->id)
        ->and($orden->estructura_id)->toBe(Partidos::parte(1, TipoEstructura::Cabina)->id)
        ->and(PedidoMovimiento::query()->sole()->estado)->toBe(EstadoPedidoMovimiento::Cancelado);
});

it('partir el vehículo con una orden abierta la deja en la parte donde quedó la pieza', function (): void {
    Mundo::vehiculoEn(2, 'La Loma');
    $pieza = Mundo::pieza(2);
    $orden = Mundo::ordenPedida($pieza);
    expect($orden->estructura_id)->toBeNull();

    Partidos::partir(2);

    expect($orden->refresh()->estructura_id)->toBe(Partidos::parte(2, TipoEstructura::Chasis)->id)
        ->and($orden->estado)->toBe(EstadoOrden::Pedida)
        ->and($orden->ubicacion_id)->toBe(ubicacion('La Loma')->id);
});

it('el formulario del pedido dice en qué parte está cada pieza y si ahí se desarma', function (): void {
    Mundo::entra('Vendedor', 'Centro');

    $piezas = collect($this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()->json('data.piezas'))->keyBy('uuid');

    expect($piezas[$this->delChasis->uuid]['parte'])->toBe('chasis')
        ->and($piezas[$this->delChasis->uuid]['donde_esta'])->toBe('Garrafas · P-1')
        ->and($piezas[$this->delChasis->uuid]['se_desarma_ahi'])->toBeFalse()
        ->and($piezas[$this->deLaCabina->uuid]['parte'])->toBe('cabina')
        ->and($piezas[$this->deLaCabina->uuid]['se_desarma_ahi'])->toBeTrue();
});

it('la consulta por una pieza del chasis le llega al buscador de donde está el chasis y lo sigue si lo mueven', function (): void {
    $consulta = Mundo::consultaHecha(1, $this->delChasis);
    expect($consulta->ubicacion_id)->toBe(ubicacion('Garrafas')->id);

    ($this->mover)(TipoEstructura::Chasis, 'Parque Industrial');

    expect($consulta->refresh()->ubicacion_id)->toBe(ubicacion('Parque Industrial')->id);
});
