<?php

declare(strict_types=1);

use App\Modules\Identidad\Contracts\EstadoAutorizacion;
use App\Modules\Identidad\Domain\Models\Autorizacion;
use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Enums\PrioridadOrden;
use Tests\Modules\Ordenes\Support\Mundo;

/* E2-ORD-05 y E2-IDE-01 · §6.5 «Prioridad "cliente esperando"». */

const SOBRE_EL_LIMITE = 'prioridad_sobre_limite';

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    Mundo::vehiculoEn(1, 'La Loma');
    $this->vendedor = usuarioConRolInicial('Vendedor');
    $this->urgente = fn (array $extra = []) => Mundo::pedir(Mundo::pieza(1), ['cliente_esperando' => true, ...$extra])->assertCreated();
    $this->opciones = fn () => $this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()->json('data.cliente_esperando');
});

it('cada vendedor marca «cliente esperando» hasta su límite; la que lo pasa sale normal y pide la autorización', function (): void {
    Mundo::como($this->vendedor, 'Centro');

    ($this->urgente)()->assertJsonPath('data.cliente_esperando', true);
    ($this->urgente)()->assertJsonPath('data.cliente_esperando', true);
    expect(($this->opciones)())->toBe(['usadas' => 2, 'limite' => 3]);
    ($this->urgente)()->assertJsonPath('data.cliente_esperando', true);
    $cuarta = ($this->urgente)(['motivo_excepcion' => 'Viene de otra ciudad y se vuelve hoy.'])
        ->assertJsonPath('data.cliente_esperando', false)->assertJsonPath('data.estado', 'pedida')->json('data.uuid');

    $pedido = Autorizacion::query()->where('tipo', SOBRE_EL_LIMITE)->sole();
    expect($pedido)->sujeto_uuid->toBe($cuarta)->estado->toBe(EstadoAutorizacion::Pendiente)
        ->motivo_solicitud->toBe('Viene de otra ciudad y se vuelve hoy.')
        ->and(($this->opciones)())->toBe(['usadas' => 3, 'limite' => 3]);
});

it('cuando el superior autoriza pasar el límite, la orden sube a «cliente esperando»; el vendedor no se la autoriza solo', function (): void {
    Mundo::parametro(OrdenesParametro::ClienteEsperandoLimitePorVendedor, 0);
    Mundo::como($this->vendedor, 'Centro');
    $orden = ($this->urgente)()->assertJsonPath('data.cliente_esperando', false)->json('data.uuid');
    $pedido = Autorizacion::query()->where('tipo', SOBRE_EL_LIMITE)->sole();

    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}/aprobar")->assertForbidden();
    $supervisor = Mundo::entra('Supervisión y dirección', 'Centro');
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}/aprobar")->assertOk();

    $this->getJson("/api/v1/ordenes/{$orden}")->assertOk()->assertJsonPath('data.cliente_esperando', true);
    expect($pedido->refresh())->estado->toBe(EstadoAutorizacion::Consumida)->resuelta_por->toBe($supervisor->id);
});

it('si el superior no la autoriza, la orden sigue como normal', function (): void {
    Mundo::parametro(OrdenesParametro::ClienteEsperandoLimitePorVendedor, 0);
    Mundo::como($this->vendedor, 'Centro');
    $orden = ($this->urgente)()->json('data.uuid');
    $pedido = Autorizacion::query()->where('tipo', SOBRE_EL_LIMITE)->sole();

    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}/rechazar", ['motivo' => 'Hoy no hay gente.'])->assertOk();

    $this->getJson("/api/v1/ordenes/{$orden}")->assertOk()->assertJsonPath('data.cliente_esperando', false)->assertJsonPath('data.estado', 'pedida');
});

it('el límite es por vendedor y solo cuentan las órdenes abiertas', function (): void {
    Mundo::parametro(OrdenesParametro::ClienteEsperandoLimitePorVendedor, 1);
    Mundo::como($this->vendedor, 'Centro');
    $primera = ($this->urgente)()->assertJsonPath('data.cliente_esperando', true)->json('data.uuid');
    ($this->urgente)()->assertJsonPath('data.cliente_esperando', false);

    Mundo::entra('Vendedor', 'Ruta');
    ($this->urgente)()->assertJsonPath('data.cliente_esperando', true);

    Mundo::entra('Predio', 'La Loma');
    $this->postJson("/api/v1/ordenes/{$primera}/tomar")->assertOk();
    $this->postJson("/api/v1/ordenes/{$primera}/lista")->assertOk();
    Mundo::como($this->vendedor, 'Centro');
    expect(($this->opciones)())->toBe(['usadas' => 0, 'limite' => 1]);
    ($this->urgente)()->assertJsonPath('data.cliente_esperando', true);
});

it('pasar el límite pide autorización siempre: el cliente no la puede apagar', function (): void {
    $this->actingAs(usuarioConPermisos(['parametros.editar']));

    $this->putJson('/api/v1/identidad/autorizaciones/tipos/'.SOBRE_EL_LIMITE, ['requiere' => false])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'autorizacion_obligatoria');
});

it('una orden sin la marca no gasta el límite ni pide nada', function (): void {
    Mundo::como($this->vendedor, 'Centro');
    Mundo::pedir(Mundo::pieza(1))->assertCreated()->assertJsonPath('data.cliente_esperando', false);

    expect(($this->opciones)())->toBe(['usadas' => 0, 'limite' => 3])
        ->and(Autorizacion::query()->exists())->toBeFalse()
        ->and(PrioridadOrden::Normal->value)->toBe('normal');
});
