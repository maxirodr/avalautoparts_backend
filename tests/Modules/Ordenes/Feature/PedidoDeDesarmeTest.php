<?php

declare(strict_types=1);

use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Illuminate\Support\Str;
use Tests\Modules\Ordenes\Support\Mundo;

/* E2-ORD-02 · §6.5 «La orden de desarme» y C.5 «El pedido de desarme». */

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
});

it('el pedido va del vendedor al predio sin aprobaciones en el medio y queda pedida con su fecha', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $pieza = Mundo::pieza(1);
    $vendedor = Mundo::entra('Vendedor', 'Centro');

    $respuesta = Mundo::pedir($pieza, ['nota' => 'La quiere completa, con el vidrio y el burlete.', 'cliente_nombre' => 'Taller Ficticio'])
        ->assertCreated()
        ->assertJsonPath('data.estado', 'pedida')
        ->assertJsonPath('data.ubicacion', 'La Loma')
        ->assertJsonPath('data.area', 'exterior')
        ->assertJsonPath('data.sucursal_retiro', 'Centro')
        ->assertJsonPath('data.cliente_nombre', 'Taller Ficticio')
        ->assertJsonPath('data.nota', 'La quiere completa, con el vidrio y el burlete.')
        ->assertJsonPath('data.vehiculo.rp', 95001)
        ->assertJsonPath('data.vendedor.uuid', $vendedor->uuid)
        ->assertJsonPath('data.asignada_a', null);

    $orden = OrdenDesarme::query()->sole();
    expect($orden->estado)->toBe(EstadoOrden::Pedida)
        ->and($orden->historial()->sole()->estado_hacia)->toBe(EstadoOrden::Pedida)
        ->and($orden->historial()->sole()->created_by)->toBe($vendedor->id)
        ->and($respuesta->json('data.pedida_at'))->toBe($orden->pedida_at->toIso8601String());
});

it('reenviar el mismo pedido devuelve la orden que ya estaba: el doble clic no duplica la orden ni el aviso', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $pieza = Mundo::pieza(1);
    $desarmador = usuarioConRolInicial('Predio');
    Mundo::entra('Vendedor', 'Centro');
    $pedido = ['uuid' => (string) Str::uuid7(), 'pieza_uuid' => $pieza->uuid, 'dirigida_a_uuid' => $desarmador->uuid];

    $primera = $this->postJson('/api/v1/ordenes', $pedido)->assertCreated()->json('data.uuid');
    $segunda = $this->postJson('/api/v1/ordenes', $pedido)->assertCreated()->json('data.uuid');

    expect($segunda)->toBe($primera)
        ->and(OrdenDesarme::query()->count())->toBe(1)
        ->and(Aviso::query()->where('tipo', 'orden_dirigida')->count())->toBe(1);
});

it('una pieza tiene una sola orden abierta, la pida quien la pida', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $pieza = Mundo::pieza(1);
    Mundo::ordenPedida($pieza);

    Mundo::pedir($pieza)->assertUnprocessable()->assertJsonPath('errors.regla', 'orden_ya_pedida');
    Mundo::entra('Vendedor', 'Ruta');
    Mundo::pedir($pieza)->assertUnprocessable()->assertJsonPath('errors.regla', 'orden_ya_pedida');

    expect(OrdenDesarme::query()->count())->toBe(1);
});

it('la base no deja dos órdenes abiertas de la misma pieza aunque se salteen las reglas', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $orden = Mundo::ordenPedida(Mundo::pieza(1));

    $copia = $orden->replicate(['abierta_clave'])->forceFill(['uuid' => (string) Str::uuid7()]);

    expect(fn () => $copia->save())->toThrow(Illuminate\Database\UniqueConstraintViolationException::class);
});

it('no se pide el desarme de un Caso Complicado, de un caso anulado ni de un 08', function (string $regla, array $caso): void {
    casoConId(1, 95001, ...$caso);
    Mundo::vehiculoEn(1, 'La Loma');
    $pieza = Mundo::pieza(1);
    Mundo::entra('Vendedor', 'Centro');

    Mundo::pedir($pieza)->assertUnprocessable()->assertJsonPath('errors.regla', $regla);
    $this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()->assertJsonPath('data.bloqueo', fn (?string $texto): bool => $texto !== null);

    expect(OrdenDesarme::query()->exists())->toBeFalse();
})->with([
    'Caso Complicado' => ['caso_complicado', ['complicado' => true]],
    'caso anulado' => ['caso_anulado', ['estado' => 'anulado']],
    'formulario 08' => ['no_se_desarma', ['tipoCaso' => 'formulario_08']],
]);

it('no se pide una pieza que ya no está puesta en el vehículo, que se descartó o que no existe', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $descartada = Mundo::pieza(1, confirmacion: ConfirmacionPieza::Descartada);
    $desarmada = Mundo::pieza(1);
    $desarmada->forceFill(['situacion' => 'desarmada'])->save();
    Mundo::entra('Vendedor', 'Centro');

    Mundo::pedir($descartada)->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_no_esta_en_el_vehiculo');
    Mundo::pedir($desarmada)->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_no_esta_en_el_vehiculo');
    $this->postJson('/api/v1/ordenes', ['uuid' => (string) Str::uuid7(), 'pieza_uuid' => (string) Str::uuid7()])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_inexistente');
});

it('no se pide el desarme de un vehículo que todavía no está en ningún lugar', function (): void {
    casoConId(1, 95001);
    $pieza = Mundo::pieza(1);
    Mundo::entra('Vendedor', 'Centro');

    Mundo::pedir($pieza)->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_sin_ubicacion');
});

it('la orden se encamina sola a la ubicación donde está el vehículo y al área que saca esa pieza', function (): void {
    Mundo::vehiculoEn(1, 'Parque Industrial');
    Mundo::vehiculoEn(2, 'La Loma');
    Mundo::entra('Vendedor', 'Centro');

    Mundo::pedir(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES))->assertCreated()
        ->assertJsonPath('data.ubicacion', 'Parque Industrial')->assertJsonPath('data.area', 'interior')
        ->assertJsonPath('data.area_etiqueta', 'Desarme de interior')->assertJsonPath('data.estado', 'pedida');
    Mundo::pedir(Mundo::pieza(1))->assertCreated()
        ->assertJsonPath('data.ubicacion', 'Parque Industrial')->assertJsonPath('data.area', 'exterior')->assertJsonPath('data.estado', 'pedida');
    Mundo::pedir(Mundo::pieza(2))->assertCreated()
        ->assertJsonPath('data.ubicacion', 'La Loma')->assertJsonPath('data.area', 'exterior')->assertJsonPath('data.estado', 'pedida');
});

it('si el vehículo está donde no se hace ese desarme, la orden queda esperando el auto', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    Mundo::vehiculoEn(2, 'Garrafas');
    Mundo::entra('Vendedor', 'Centro');

    // La Loma desarma exterior pero no tiene elevador: la caja espera que lleven el auto al interior.
    Mundo::pedir(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES))->assertCreated()
        ->assertJsonPath('data.estado', 'esperando_auto')->assertJsonPath('data.ubicacion', 'La Loma')
        ->assertJsonPath('message', 'Pedido cargado. El vehículo está donde no se hace ese desarme: espera que lo lleven.');
    Mundo::pedir(Mundo::pieza(2))->assertCreated()->assertJsonPath('data.estado', 'esperando_auto')->assertJsonPath('data.ubicacion', 'Garrafas');
});

it('qué piezas van al desarme de interior lo configura el cliente', function (): void {
    Mundo::vehiculoEn(1, 'Parque Industrial');
    $catalogo = PiezaCatalogo::factory()->create(['codigo_oficial' => '9911']);
    $pieza = Mundo::pieza(1);
    $pieza->forceFill(['pieza_catalogo_id' => $catalogo->id])->save();
    Mundo::parametro(OrdenesParametro::PiezasDeInterior, ['9911']);
    Mundo::entra('Vendedor', 'Centro');

    Mundo::pedir($pieza)->assertCreated()->assertJsonPath('data.area', 'interior');
    Mundo::pedir(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES))->assertCreated()->assertJsonPath('data.area', 'exterior');
});

it('si el vehículo se mueve, la orden lo sigue: sale cuando llega adonde se desarma y vuelve a esperar si se va', function (): void {
    Mundo::vehiculoEn(1, 'Garrafas');
    $orden = Mundo::ordenPedida(Mundo::pieza(1));
    expect($orden->estado)->toBe(EstadoOrden::EsperandoAuto);

    Mundo::vehiculoEn(1, 'La Loma');
    expect($orden->refresh())->estado->toBe(EstadoOrden::Pedida)->ubicacion_id->toBe(ubicacion('La Loma')->id)
        ->and($orden->historial()->orderByDesc('id')->first()->motivo)->toBe('El vehículo cambió de lugar');

    Mundo::vehiculoEn(1, 'Parque Industrial');
    expect($orden->refresh())->estado->toBe(EstadoOrden::Pedida)->ubicacion_id->toBe(ubicacion('Parque Industrial')->id);

    Mundo::vehiculoEn(1, 'Garrafas');
    expect($orden->refresh())->estado->toBe(EstadoOrden::EsperandoAuto)->ubicacion_id->toBe(ubicacion('Garrafas')->id);
});

it('la orden que alguien ya está haciendo no cambia de lugar aunque muevan el vehículo', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $orden = Mundo::ordenPedida(Mundo::pieza(1));
    Mundo::tomada($orden);

    Mundo::vehiculoEn(1, 'Garrafas');

    expect($orden->refresh())->estado->toBe(EstadoOrden::EnDesarme)->ubicacion_id->toBe(ubicacion('La Loma')->id);
});

it('la orden se puede dirigir a una persona puntual que desarma, y solo a ella le llega el aviso', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $especialista = usuarioConRolInicial('Predio');
    $cajero = usuarioConRolInicial('Facturación');
    Mundo::entra('Vendedor', 'Centro');

    Mundo::pedir(Mundo::pieza(1), ['dirigida_a_uuid' => $cajero->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'persona_no_desarma');
    Mundo::pedir(Mundo::pieza(1), ['dirigida_a_uuid' => $especialista->uuid])->assertCreated()->assertJsonPath('data.dirigida_a.uuid', $especialista->uuid);

    expect(Mundo::recibieron('orden_dirigida'))->toBe([$especialista->id]);
});

it('la sucursal donde el cliente la retira tiene que ser una donde se vende', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    Mundo::entra('Vendedor', 'Centro');

    Mundo::pedir(Mundo::pieza(1), ['sucursal_retiro_uuid' => ubicacion('Garrafas')->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'no_es_sucursal');
    Mundo::pedir(Mundo::pieza(1), ['sucursal_retiro_uuid' => ubicacion('Ruta')->uuid])->assertCreated()->assertJsonPath('data.sucursal_retiro', 'Ruta');
});

it('el formulario del pedido muestra las piezas puestas del vehículo, adónde llega cada una y cuáles ya están pedidas', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $capot = Mundo::pieza(1, codigo: '0200');
    $caja = Mundo::pieza(1, conDocumentacion: true, codigo: Mundo::CAJA_DE_VELOCIDADES, confirmacion: ConfirmacionPieza::Sugerida);
    Mundo::pieza(1, confirmacion: ConfirmacionPieza::Descartada);
    Mundo::ordenPedida($capot);

    $opciones = $this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()
        ->assertJsonPath('data.vehiculo.rp', 95001)
        ->assertJsonPath('data.ubicacion', 'La Loma')
        ->assertJsonPath('data.bloqueo', null)
        ->assertJsonCount(2, 'data.piezas')
        ->assertJsonPath('data.cliente_esperando', ['usadas' => 0, 'limite' => 3])
        ->assertJsonPath('data.sucursal_retiro_uuid', ubicacion('Centro')->uuid)
        ->json('data');

    $porUuid = collect($opciones['piezas'])->keyBy('uuid');
    expect($porUuid[$capot->uuid])->toMatchArray(['codigo' => '0200', 'condicion_entrega' => 'NO SE PERMITE DESPIEZADO', 'area' => 'interior', 'se_desarma_ahi' => false, 'ya_pedida' => true, 'necesita_autorizacion' => false])
        ->and($porUuid[$caja->uuid])->toMatchArray(['area' => 'interior', 'a_confirmar' => true, 'ya_pedida' => false, 'necesita_autorizacion' => true])
        ->and(collect($opciones['sucursales_retiro'])->pluck('nombre')->all())->toBe(['Centro', 'Ruta']);
});
