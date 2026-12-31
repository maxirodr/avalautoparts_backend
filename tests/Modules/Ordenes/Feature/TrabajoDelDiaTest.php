<?php

declare(strict_types=1);

use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenHistorial;
use App\Modules\Stock\Contracts\DesarmeDePiezas;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use Illuminate\Support\Str;
use Tests\Modules\Ordenes\Support\Mundo;

/* E2-ORD-03 y E2-ORD-09 · §6.5 «la misma pantalla de trabajo del día» y C.5 «Mi trabajo de hoy». */

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    Mundo::vehiculoEn(1, 'La Loma');
    $this->trabajo = fn () => $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk();
});

it('el desarmador ve las órdenes de la ubicación donde trabaja hoy, no las de otro predio ni las que todavía no se pueden hacer', function (): void {
    Mundo::vehiculoEn(2, 'Parque Industrial');
    Mundo::vehiculoEn(3, 'Garrafas');
    $deLaLoma = Mundo::ordenPedida(Mundo::pieza(1));
    $deParque = Mundo::ordenPedida(Mundo::pieza(2));
    Mundo::ordenPedida(Mundo::pieza(3));
    Mundo::ordenPedida(Mundo::pieza(1, conDocumentacion: true));

    Mundo::entra('Predio', 'La Loma');
    ($this->trabajo)()->assertJsonCount(1, 'data.ordenes')->assertJsonPath('data.ordenes.0.uuid', $deLaLoma->uuid)
        ->assertJsonPath('data.ordenes.0.vehiculo.rp', 95001)
        ->assertJsonPath('data.ordenes.0.vehiculo.donde_esta', fn (string $donde): bool => str_contains($donde, 'La Loma'))
        ->assertJsonCount(0, 'data.en_curso')->assertJsonCount(0, 'data.consultas');

    Mundo::entra('Predio', 'Parque Industrial');
    ($this->trabajo)()->assertJsonCount(1, 'data.ordenes')->assertJsonPath('data.ordenes.0.uuid', $deParque->uuid);

    Mundo::entra('Predio', 'Garrafas');
    ($this->trabajo)()->assertJsonCount(0, 'data.ordenes');
});

it('primero aparecen las de cliente esperando y después por orden de llegada', function (): void {
    $vendedor = usuarioConRolInicial('Vendedor');
    $primera = Mundo::ordenPedida(Mundo::pieza(1), $vendedor);
    $this->travel(5)->minutes();
    $segunda = Mundo::ordenPedida(Mundo::pieza(1), $vendedor);
    $this->travel(5)->minutes();
    $urgente = Mundo::ordenPedida(Mundo::pieza(1), $vendedor, ['cliente_esperando' => true]);

    Mundo::entra('Predio', 'La Loma');
    ($this->trabajo)()->assertJsonPath('data.cliente_esperando', 1)
        ->assertJsonPath('data.ordenes.*.uuid', [$urgente->uuid, $primera->uuid, $segunda->uuid])
        ->assertJsonPath('data.ordenes.0.cliente_esperando', true);
});

it('el buscador usa la misma pantalla: ve sus consultas y sus órdenes; el desarmador no ve consultas', function (): void {
    $orden = Mundo::ordenPedida(Mundo::pieza(1));
    $consulta = Mundo::consultaHecha(1);

    Mundo::entra('Buscador', 'La Loma');
    ($this->trabajo)()->assertJsonPath('data.ordenes.0.uuid', $orden->uuid)->assertJsonPath('data.consultas.0.uuid', $consulta->uuid);
    Mundo::entra('Predio', 'La Loma');
    ($this->trabajo)()->assertJsonPath('data.ordenes.0.uuid', $orden->uuid)->assertJsonCount(0, 'data.consultas');
});

it('la orden dirigida a una persona la ve solo esa persona, esté donde esté', function (): void {
    $especialista = usuarioConRolInicial('Predio');
    $orden = Mundo::ordenPedida(Mundo::pieza(1), extra: ['dirigida_a_uuid' => $especialista->uuid]);

    Mundo::entra('Predio', 'La Loma');
    ($this->trabajo)()->assertJsonCount(0, 'data.ordenes');
    $this->postJson("/api/v1/ordenes/{$orden->uuid}/tomar")->assertNotFound();

    Mundo::como($especialista, 'Parque Industrial');
    ($this->trabajo)()->assertJsonPath('data.ordenes.0.uuid', $orden->uuid);
    $this->postJson("/api/v1/ordenes/{$orden->uuid}/tomar")->assertOk()->assertJsonPath('data.estado', 'en_desarme');
});

it('la condición de entrega de la pieza está a la vista de quien la saca', function (): void {
    Mundo::vehiculoEn(2, 'Parque Industrial');
    $orden = Mundo::ordenPedida(Mundo::pieza(2, codigo: '0200'));

    Mundo::entra('Predio', 'Parque Industrial');
    ($this->trabajo)()->assertJsonPath('data.ordenes.0.pieza.condicion_entrega', 'NO SE PERMITE DESPIEZADO')->assertJsonPath('data.ordenes.0.pieza.codigo', '0200');
    $this->getJson("/api/v1/ordenes/{$orden->uuid}")->assertOk()->assertJsonPath('data.pieza.condicion_entrega', 'NO SE PERMITE DESPIEZADO');
});

it('«la hago»: la orden pasa a en desarme a nombre de quien la tomó, y nadie más la toma', function (): void {
    $orden = Mundo::ordenPedida(Mundo::pieza(1));

    $desarmador = Mundo::entra('Predio', 'La Loma');
    $this->postJson("/api/v1/ordenes/{$orden->uuid}/tomar")->assertOk()
        ->assertJsonPath('data.estado', 'en_desarme')->assertJsonPath('data.asignada_a.uuid', $desarmador->uuid)
        ->assertJsonPath('data.en_desarme_at', fn (?string $cuando): bool => $cuando !== null);
    $this->postJson("/api/v1/ordenes/{$orden->uuid}/tomar")->assertOk();
    ($this->trabajo)()->assertJsonCount(0, 'data.ordenes')->assertJsonPath('data.en_curso.0.uuid', $orden->uuid);

    Mundo::entra('Buscador', 'La Loma');
    $this->postJson("/api/v1/ordenes/{$orden->uuid}/tomar")->assertUnprocessable()->assertJsonPath('errors.regla', 'orden_ya_tomada');
    ($this->trabajo)()->assertJsonCount(0, 'data.ordenes')->assertJsonCount(0, 'data.en_curso');

    expect($orden->refresh())->estado->toBe(EstadoOrden::EnDesarme)->asignada_a->toBe($desarmador->id)
        ->and(OrdenHistorial::query()->where('orden_id', $orden->id)->count())->toBe(2);
});

it('no se toma una orden que espera el auto ni una que espera la autorización', function (): void {
    Mundo::vehiculoEn(3, 'Garrafas');
    $esperandoAuto = Mundo::ordenPedida(Mundo::pieza(3));
    $esperandoAutorizacion = Mundo::ordenPedida(Mundo::pieza(1, conDocumentacion: true));

    Mundo::entra('Predio', 'Garrafas');
    $this->postJson("/api/v1/ordenes/{$esperandoAuto->uuid}/tomar")->assertUnprocessable()->assertJsonPath('errors.regla', 'orden_esperando_auto');
    Mundo::entra('Predio', 'La Loma');
    $this->postJson("/api/v1/ordenes/{$esperandoAutorizacion->uuid}/tomar")->assertUnprocessable()->assertJsonPath('errors.regla', 'orden_esperando_autorizacion');
});

it('al marcarla lista la pieza queda desarmada en el stock, donde está el vehículo y con la orden en su historia', function (): void {
    $vendedor = usuarioConRolInicial('Vendedor');
    $pieza = Mundo::pieza(1, confirmacion: ConfirmacionPieza::Sugerida);
    $orden = Mundo::ordenPedida($pieza, $vendedor);
    $desarmador = Mundo::tomada($orden);

    $this->postJson("/api/v1/ordenes/{$orden->uuid}/lista")->assertOk()
        ->assertJsonPath('data.estado', 'lista')->assertJsonPath('data.abierta', false)
        ->assertJsonPath('data.lista_at', fn (?string $cuando): bool => $cuando !== null);

    $historia = PiezaHistorial::query()->where(['pieza_id' => $pieza->id, 'referencia_tipo' => 'orden_desarme'])->sole();
    expect($pieza->refresh())->situacion->toBe(SituacionPieza::Desarmada)->ubicacion_id->toBe(ubicacion('La Loma')->id)
        ->confirmacion->toBe(ConfirmacionPieza::Confirmada)
        ->and($historia)->referencia_id->toBe($orden->uuid)->created_by->toBe($desarmador->id)
        ->and(Mundo::recibieron('orden_lista'))->toBe([$vendedor->id]);
    ($this->trabajo)()->assertJsonCount(0, 'data.en_curso')->assertJsonPath('data.terminadas_hoy', 1);
});

it('marcarla lista dos veces no hace nada nuevo: ni otro movimiento de stock ni otro aviso', function (): void {
    $pieza = Mundo::pieza(1);
    $orden = Mundo::ordenPedida($pieza);
    Mundo::tomada($orden);

    $this->postJson("/api/v1/ordenes/{$orden->uuid}/lista")->assertOk();
    $this->postJson("/api/v1/ordenes/{$orden->uuid}/lista")->assertOk()->assertJsonPath('data.estado', 'lista');
    app(DesarmeDePiezas::class)->desarmada($pieza->uuid, $orden->uuid, null);

    expect(PiezaHistorial::query()->where(['pieza_id' => $pieza->id, 'referencia_tipo' => 'orden_desarme'])->count())->toBe(1)
        ->and(OrdenHistorial::query()->where('orden_id', $orden->id)->count())->toBe(3)
        ->and(Aviso::query()->where('tipo', 'orden_lista')->count())->toBe(1);
});

it('la marca lista quien la tomó, y no antes de tomarla', function (): void {
    $orden = Mundo::ordenPedida(Mundo::pieza(1));

    Mundo::entra('Buscador', 'La Loma');
    $this->postJson("/api/v1/ordenes/{$orden->uuid}/lista")->assertUnprocessable()->assertJsonPath('errors.regla', 'orden_sin_tomar');
    Mundo::tomada($orden);
    Mundo::entra('Buscador', 'La Loma');
    $this->postJson("/api/v1/ordenes/{$orden->uuid}/lista")->assertUnprocessable()->assertJsonPath('errors.regla', 'orden_de_otro');

    expect($orden->refresh()->estado)->toBe(EstadoOrden::EnDesarme);
});

it('si la pieza ya no está puesta en el vehículo, la orden no queda lista y nada cambia', function (): void {
    $pieza = Mundo::pieza(1);
    $orden = Mundo::ordenPedida($pieza);
    Mundo::tomada($orden);
    app(DesarmeDePiezas::class)->desarmada($pieza->uuid, (string) Str::uuid7(), null);

    $this->postJson("/api/v1/ordenes/{$orden->uuid}/lista")->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_no_esta_puesta');

    expect($orden->refresh()->estado)->toBe(EstadoOrden::EnDesarme)->and(Aviso::query()->where('tipo', 'orden_lista')->exists())->toBeFalse();
});
