<?php

declare(strict_types=1);

use App\Modules\Stock\Events\PiezaRecibidaEnDestino;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\Ordenes\Support\Mundo;

/*
| E2-ORD-10 · §6.5: cuando la pieza llega a la sucursal de retiro, aviso al vendedor que la pidió; si el trámite no la
| habilitó, el aviso lo dice. Stock publica `PiezaRecibidaEnDestino` al recibir el remito interno.
*/

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    Mundo::vehiculoEn(1, 'La Loma');
    $this->vendedor = usuarioConRolInicial('Vendedor');
    $this->pieza = Mundo::pieza(1);
    Mundo::como($this->vendedor, 'Centro');
    $this->orden = Mundo::ordenPedida($this->pieza, $this->vendedor);
    $this->llega = fn (string $sucursal) => event(new PiezaRecibidaEnDestino($this->pieza->uuid, $this->pieza->caso_id, ubicacion($sucursal)->id, (string) Str::uuid7()));
    $this->avisos = fn (): array => DB::table('avisos')->where('tipo', 'orden_llego_a_sucursal')->pluck('cuerpo')->all();
});

it('cuando la pieza de una orden lista llega a la sucursal de retiro, el vendedor que la pidió recibe el aviso una sola vez', function (): void {
    Mundo::tomada($this->orden);
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/lista")->assertOk();

    ($this->llega)('Centro');
    ($this->llega)('Centro');

    expect(Mundo::recibieron('orden_llego_a_sucursal'))->toBe([$this->vendedor->id])
        ->and(($this->avisos)())->toHaveCount(1)
        ->and(($this->avisos)()[0])->toStartWith('Llegó a Centro: ')->not->toContain('trámite');
    Mundo::como($this->vendedor, 'Centro');
    expect($this->getJson("/api/v1/ordenes/{$this->orden->uuid}")->assertOk()->json('data.llego_a_sucursal_at'))->not->toBeNull();
});

it('si llega a otra ubicación que no es la de retiro, o la orden todavía no está lista, no avisa', function (): void {
    ($this->llega)('Centro');
    expect(Mundo::recibieron('orden_llego_a_sucursal'))->toBe([]);

    Mundo::tomada($this->orden);
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/lista")->assertOk();
    ($this->llega)('Ruta');

    expect(Mundo::recibieron('orden_llego_a_sucursal'))->toBe([])
        ->and($this->orden->refresh()->llego_a_sucursal_at)->toBeNull();
});

it('si el trámite todavía no habilitó la pieza, el aviso de llegada lo dice', function (): void {
    Mundo::tomada($this->orden);
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/lista")->assertOk();
    DB::table('piezas')->where('id', $this->pieza->id)->update(['con_documentacion' => true, 'habilitacion' => 'pendiente']);

    ($this->llega)('Centro');

    expect(($this->avisos)()[0])->toContain('Todavía no se puede entregar: el trámite no la habilitó.');
});
