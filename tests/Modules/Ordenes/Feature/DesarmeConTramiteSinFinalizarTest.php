<?php

declare(strict_types=1);

use App\Modules\Identidad\Contracts\EstadoAutorizacion;
use App\Modules\Identidad\Domain\Models\Autorizacion;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use Tests\Modules\Ordenes\Support\Mundo;

/* E2-ORD-11 y E2-IDE-01 · §6.3 y §6.5 «sin aprobaciones en el medio, salvo que la pieza tenga el trámite sin finalizar». */

const SIN_FINALIZAR = 'desarme_tramite_sin_finalizar';

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    Mundo::vehiculoEn(1, 'La Loma');
    $this->vendedor = usuarioConRolInicial('Vendedor');
    $this->pieza = Mundo::pieza(1, conDocumentacion: true);
});

it('la pieza con el trámite sin finalizar no sale al predio: la orden espera la autorización del supervisor', function (): void {
    Mundo::como($this->vendedor, 'Centro');
    $uuid = Mundo::pedir($this->pieza, ['motivo_excepcion' => 'El cliente la necesita para entregar un auto.'])->assertCreated()
        ->assertJsonPath('data.estado', 'esperando_autorizacion')->assertJsonPath('data.esperando_autorizacion', true)
        ->assertJsonPath('message', 'Pedido cargado. Espera la autorización del supervisor porque el trámite no está finalizado.')
        ->json('data.uuid');

    $orden = OrdenDesarme::query()->where('uuid', $uuid)->sole();
    expect(Mundo::autorizacion($orden, SIN_FINALIZAR))->estado->toBe(EstadoAutorizacion::Pendiente)
        ->motivo_solicitud->toBe('El cliente la necesita para entregar un auto.')
        ->resumen->toBe('Desarmar una pieza del RP 95001 con el trámite sin finalizar');
    Mundo::entra('Predio', 'La Loma');
    $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk()->assertJsonCount(0, 'data.ordenes');
});

it('autorizada por quien autoriza excepciones del trámite, la orden sale al predio', function (): void {
    $orden = Mundo::ordenPedida($this->pieza, $this->vendedor);
    $pedido = Mundo::autorizacion($orden, SIN_FINALIZAR);

    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}/aprobar")->assertForbidden();
    // Quien autoriza otras cosas (la prioridad, los ajustes de stock) ni siquiera ve este pedido.
    Mundo::como(usuarioConPermisos(['ordenes.autorizar_prioridad', 'stock.aprobar_ajuste']), 'Centro');
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}/aprobar")->assertNotFound();
    Mundo::como(usuarioConPermisos(['tramites.autorizar_excepcion']), 'Centro');
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}/aprobar")->assertOk();

    expect($orden->refresh())->estado->toBe(EstadoOrden::Pedida)->autorizacion_tramite_id->toBe($pedido->id)
        ->and($orden->historial()->orderByDesc('id')->first()->motivo)->toBe('Excepción del trámite autorizada');
    Mundo::entra('Predio', 'La Loma');
    $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk()->assertJsonPath('data.ordenes.0.uuid', $orden->uuid);
});

it('autorizada con el vehículo donde no se hace ese desarme, la orden queda esperando el auto', function (): void {
    Mundo::vehiculoEn(2, 'Garrafas');
    $orden = Mundo::ordenPedida(Mundo::pieza(2, conDocumentacion: true), $this->vendedor);

    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->postJson('/api/v1/identidad/autorizaciones/'.Mundo::autorizacion($orden, SIN_FINALIZAR)->uuid.'/aprobar')->assertOk();

    expect($orden->refresh()->estado)->toBe(EstadoOrden::EsperandoAuto);
});

it('si no se autoriza, la orden queda rechazada con el motivo y la pieza se puede volver a pedir', function (): void {
    $orden = Mundo::ordenPedida($this->pieza, $this->vendedor);

    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->postJson('/api/v1/identidad/autorizaciones/'.Mundo::autorizacion($orden, SIN_FINALIZAR)->uuid.'/rechazar', ['motivo' => 'Falta poco para que finalice.'])->assertOk();

    expect($orden->refresh())->estado->toBe(EstadoOrden::Rechazada)->rechazada_at->not->toBeNull()
        ->and($orden->historial()->orderByDesc('id')->first()->motivo)->toBe('No se autorizó desarmar con el trámite sin finalizar: Falta poco para que finalice.');
    Mundo::como($this->vendedor, 'Centro');
    Mundo::pedir($this->pieza)->assertCreated()->assertJsonPath('data.estado', 'esperando_autorizacion');
});

it('la pieza habilitada por el trámite y la que no lleva documentación no piden autorización', function (): void {
    $this->pieza->forceFill(['habilitacion' => HabilitacionPieza::Habilitada])->save();
    Mundo::como($this->vendedor, 'Centro');

    Mundo::pedir($this->pieza)->assertCreated()->assertJsonPath('data.estado', 'pedida');
    Mundo::pedir(Mundo::pieza(1))->assertCreated()->assertJsonPath('data.estado', 'pedida');

    expect(Autorizacion::query()->exists())->toBeFalse();
});

it('desarmar con el trámite sin finalizar pide autorización siempre: el cliente no la puede apagar', function (): void {
    $this->actingAs(usuarioConPermisos(['parametros.editar']));

    $this->putJson('/api/v1/identidad/autorizaciones/tipos/'.SIN_FINALIZAR, ['requiere' => false])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'autorizacion_obligatoria');
});
