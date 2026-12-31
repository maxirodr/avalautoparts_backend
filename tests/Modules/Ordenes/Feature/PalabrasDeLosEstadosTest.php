<?php

declare(strict_types=1);

use App\Shared\Etiquetas\EtiquetaEstado;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Ordenes\Support\Mundo;

/*
| §8 «las palabras exactas de cada estado» las define el cliente: órdenes, consultas y rechazos traen, además de la
| clave estable, la palabra que el cliente eligió (E1-IDE-09). Y el selector de piezas dice qué puede hacer cada uno.
*/

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    Mundo::fotosDeMentira();
    Mundo::vehiculoEn(1, 'La Loma');
    $this->vendedor = usuarioConRolInicial('Vendedor');
    $this->renombrar = function (string $maquina, string $valor, string $palabra): void {
        $id = EtiquetaEstado::query()->where(['maquina' => $maquina, 'valor' => $valor])->value('id');
        $this->actingAs(usuarioConPermisos(['parametros.editar']));
        $this->putJson("/api/v1/etiquetas-estado/{$id}", ['etiqueta' => $palabra, 'color' => null])->assertOk();
    };
});

it('la orden trae la palabra de su estado además de la clave, y cambia cuando el cliente la edita', function (): void {
    $orden = Mundo::ordenPedida(Mundo::pieza(1), $this->vendedor);
    $inicial = $this->getJson("/api/v1/ordenes/{$orden->uuid}")->assertOk()->assertJsonPath('data.estado', 'pedida')->json('data.estado_etiqueta');
    expect($inicial)->toBeString()->not->toBe('')->not->toBe('pedida');

    ($this->renombrar)('orden_desarme.estado', 'pedida', 'En la fila del predio');

    Mundo::como($this->vendedor, 'Centro');
    $this->getJson("/api/v1/ordenes/{$orden->uuid}")->assertOk()
        ->assertJsonPath('data.estado', 'pedida')->assertJsonPath('data.estado_etiqueta', 'En la fila del predio');
    $this->getJson('/api/v1/ordenes')->assertOk()->assertJsonPath('data.0.estado_etiqueta', 'En la fila del predio');
});

it('la consulta al buscador trae la palabra de su estado', function (): void {
    $consulta = Mundo::consultaHecha(1, vendedor: $this->vendedor);
    ($this->renombrar)('consulta_buscador.estado', 'abierta', 'Esperando al buscador');

    Mundo::como($this->vendedor, 'Centro');
    $this->getJson("/api/v1/ordenes/consultas/{$consulta->uuid}")->assertOk()
        ->assertJsonPath('data.estado', 'abierta')->assertJsonPath('data.estado_etiqueta', 'Esperando al buscador');
    $this->getJson('/api/v1/ordenes/consultas')->assertOk()->assertJsonPath('data.0.estado_etiqueta', 'Esperando al buscador');
});

it('el rechazo trae la palabra del motivo y la del ajuste de stock, editables, y el aviso al vendedor usa la misma', function (): void {
    ($this->renombrar)('orden.motivo_rechazo', 'rota', 'Estaba rota al sacarla');
    ($this->renombrar)('orden.ajuste_stock', 'pendiente', 'Falta que aprueben la corrección');
    $orden = Mundo::ordenPedida(Mundo::pieza(1), $this->vendedor);
    Mundo::tomada($orden, 'Buscador');

    $this->post("/api/v1/ordenes/{$orden->uuid}/rechazar", ['motivo' => 'rota'], ['Accept' => 'application/json'])->assertOk()
        ->assertJsonPath('data.estado', 'rechazada')
        ->assertJsonPath('data.rechazo.motivo', 'rota')
        ->assertJsonPath('data.rechazo.motivo_etiqueta', 'Estaba rota al sacarla')
        ->assertJsonPath('data.rechazo.ajuste', 'pendiente')
        ->assertJsonPath('data.rechazo.ajuste_etiqueta', 'Falta que aprueben la corrección');

    expect(DB::table('avisos')->where('tipo', 'orden_rechazada')->value('cuerpo'))->toContain('Estaba rota al sacarla');
});

it('el selector de piezas del vehículo le dice a cada uno qué puede hacer: consultar, pedir o las dos cosas', function (array $permisos, array $puede): void {
    Mundo::pieza(1);
    Mundo::como(usuarioConPermisos($permisos), 'Centro');

    $this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()
        ->assertJsonPath('data.puede', $puede)
        ->assertJsonCount(1, 'data.piezas');
})->with([
    'solo consulta al buscador' => [['ordenes.consultar'], ['consultar' => true, 'pedir' => false]],
    'solo pide el desarme' => [['ordenes.crear'], ['consultar' => false, 'pedir' => true]],
    'las dos cosas' => [['ordenes.consultar', 'ordenes.crear'], ['consultar' => true, 'pedir' => true]],
]);

it('quien solo consulta ve el selector pero no puede pedir el desarme', function (): void {
    $pieza = Mundo::pieza(1);
    Mundo::como(usuarioConPermisos(['ordenes.consultar']), 'Centro');

    Mundo::pedir($pieza)->assertForbidden();
});

it('quien no consulta ni pide no entra al selector', function (): void {
    Mundo::como(usuarioConPermisos(['ordenes.trabajar', 'ordenes.responder_consulta', 'stock.consultar']), 'La Loma');

    $this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertForbidden();
});
