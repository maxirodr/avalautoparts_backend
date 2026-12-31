<?php

declare(strict_types=1);

use App\Modules\Identidad\Domain\Models\Autorizacion;
use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Ordenes\Support\Mundo;

/*
| E2-IDE-01 · §6.5 «Las excepciones siempre dejan huella… otras piden la autorización de un superior (pasar el límite de
| prioridad… desarmar una pieza con el trámite sin finalizar… el ajuste de stock por un rechazo). En todos los casos
| queda la traza». Las tres van por el mecanismo común (E1-IDE-08) y el pedido lleva a la orden. H-SUP-07/08/10.
*/

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    Mundo::fotosDeMentira();
    Mundo::vehiculoEn(1, 'La Loma');
    $this->vendedor = usuarioConRolInicial('Vendedor');
});

/** Deja una orden con ese pedido de autorización esperando, por el camino real de cada excepción. */
function ordenQueEspera(string $tipo): OrdenDesarme
{
    $vendedor = test()->vendedor;
    if ($tipo === 'prioridad_sobre_limite') {
        Mundo::parametro(OrdenesParametro::ClienteEsperandoLimitePorVendedor, 0);

        return Mundo::ordenPedida(Mundo::pieza(1), $vendedor, ['cliente_esperando' => true, 'motivo_excepcion' => 'Se vuelve hoy a su ciudad.']);
    }
    if ($tipo === 'desarme_tramite_sin_finalizar') {
        return Mundo::ordenPedida(Mundo::pieza(1, conDocumentacion: true), $vendedor, ['motivo_excepcion' => 'La necesita para entregar un auto.']);
    }
    $orden = Mundo::ordenPedida(Mundo::pieza(1), $vendedor);
    Mundo::tomada($orden, 'Buscador');
    test()->post("/api/v1/ordenes/{$orden->uuid}/rechazar", ['motivo' => 'rota', 'comentario' => 'Está partida al medio.'], ['Accept' => 'application/json'])->assertOk();

    return $orden->refresh();
}

dataset('las tres excepciones de una orden', [
    'pasar el límite de «cliente esperando»' => ['prioridad_sobre_limite', 'ordenes.autorizar_prioridad', 'tramites.autorizar_excepcion'],
    'desarmar con el trámite sin finalizar' => ['desarme_tramite_sin_finalizar', 'tramites.autorizar_excepcion', 'stock.aprobar_ajuste'],
    'el ajuste de stock por un rechazo' => ['ajuste_stock_rechazo', 'stock.aprobar_ajuste', 'ordenes.autorizar_prioridad'],
]);

it('va por el mecanismo común: le llega a quien la autoriza, con la referencia a la orden, y la orden dice qué espera', function (string $tipo, string $permiso): void {
    $orden = ordenQueEspera($tipo);
    $pedido = Mundo::autorizacion($orden, $tipo);
    Mundo::como(usuarioConPermisos([$permiso]), 'Centro');

    $this->getJson('/api/v1/identidad/autorizaciones/pendientes')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.uuid', $pedido->uuid)
        ->assertJsonPath('data.0.tipo', $tipo)
        ->assertJsonPath('data.0.sujeto', ['tipo' => 'orden_desarme', 'uuid' => $orden->uuid])
        ->assertJsonPath('data.0.puede_resolver', true);
    // Con esa referencia abre la orden para decidir, aunque no vea las órdenes de todos.
    $this->getJson("/api/v1/ordenes/{$orden->uuid}")->assertOk()
        ->assertJsonPath('data.uuid', $orden->uuid)
        ->assertJsonPath('data.autorizaciones_pendientes.0.tipo', $tipo)
        ->assertJsonPath('data.autorizaciones_pendientes.0.uuid', $pedido->uuid)
        ->assertJsonPath('data.autorizaciones_pendientes.0.accion', $this->getJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}")->json('data.accion'));
    $this->getJson('/api/v1/ordenes')->assertForbidden();
})->with('las tres excepciones de una orden');

it('quien autoriza otra cosa no ve el pedido ni abre la orden', function (string $tipo, string $permiso, string $otroPermiso): void {
    $orden = ordenQueEspera($tipo);
    Mundo::como(usuarioConPermisos([$otroPermiso]), 'Centro');

    $this->getJson('/api/v1/identidad/autorizaciones/pendientes')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/ordenes/{$orden->uuid}")->assertNotFound();
})->with('las tres excepciones de una orden');

it('resuelta, queda la traza de quién la pidió y quién la resolvió, y la orden ya no espera nada', function (string $tipo, string $permiso): void {
    $orden = ordenQueEspera($tipo);
    $pedido = Mundo::autorizacion($orden, $tipo);
    $quienPidio = $pedido->solicitada_por;
    $superior = Mundo::como(usuarioConPermisos([$permiso, 'ordenes.ver_todas']), 'Centro');

    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}/rechazar", ['motivo' => 'No corresponde.'])->assertOk();

    $this->getJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}")->assertOk()
        ->assertJsonPath('data.estado', 'rechazada')
        ->assertJsonPath('data.resuelta_por.uuid', $superior->uuid)
        ->assertJsonPath('data.motivo_resolucion', 'No corresponde.')
        ->assertJsonPath('data.sujeto.uuid', $orden->uuid);
    $this->getJson("/api/v1/ordenes/{$orden->uuid}")->assertOk()->assertJsonPath('data.autorizaciones_pendientes', []);
    expect(Autorizacion::query()->whereKey($pedido->id)->value('solicitada_por'))->toBe($quienPidio)
        ->and(DB::table('registro_actividad')->where('entidad_uuid', $pedido->uuid)->orWhere('entidad_uuid', $orden->uuid)->count())->toBeGreaterThan(0);
})->with('las tres excepciones de una orden');

it('resuelto el pedido, quien solo autoriza deja de poder abrir la orden', function (): void {
    $orden = ordenQueEspera('prioridad_sobre_limite');
    $pedido = Mundo::autorizacion($orden, 'prioridad_sobre_limite');
    Mundo::como(usuarioConPermisos(['ordenes.autorizar_prioridad']), 'Centro');
    $this->getJson("/api/v1/ordenes/{$orden->uuid}")->assertOk();

    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido->uuid}/aprobar")->assertOk();

    $this->getJson("/api/v1/ordenes/{$orden->uuid}")->assertNotFound();
});

it('al pedir, la respuesta dice si quedó esperando una autorización, cuál y su uuid', function (): void {
    Mundo::como($this->vendedor, 'Centro');

    Mundo::pedir(Mundo::pieza(1))->assertCreated()
        ->assertJsonPath('data.autorizaciones_pendientes', [])
        ->assertJsonPath('message', 'Pedido enviado al predio.');

    $respuesta = Mundo::pedir(Mundo::pieza(1, conDocumentacion: true), ['motivo_excepcion' => 'La necesita hoy.'])->assertCreated()
        ->assertJsonPath('data.esperando_autorizacion', true)
        ->assertJsonPath('data.autorizaciones_pendientes.0.tipo', 'desarme_tramite_sin_finalizar')
        ->assertJsonPath('data.autorizaciones_pendientes.0.accion', 'Desarmar una pieza con el trámite sin finalizar');
    expect($respuesta->json('data.autorizaciones_pendientes.0.uuid'))->toBe(Autorizacion::query()->where('tipo', 'desarme_tramite_sin_finalizar')->sole()->uuid);

    Mundo::parametro(OrdenesParametro::ClienteEsperandoLimitePorVendedor, 0);
    Mundo::pedir(Mundo::pieza(1), ['cliente_esperando' => true, 'motivo_excepcion' => 'Se vuelve hoy.'])->assertCreated()
        ->assertJsonPath('data.estado', 'pedida')
        ->assertJsonPath('data.autorizaciones_pendientes.0.tipo', 'prioridad_sobre_limite')
        ->assertJsonPath('message', 'Pedido enviado al predio. Pasaste tu límite de «cliente esperando»: sale como normal hasta que un superior autorice la prioridad.');
});
