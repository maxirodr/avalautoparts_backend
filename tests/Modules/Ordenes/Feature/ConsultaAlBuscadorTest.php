<?php

declare(strict_types=1);

use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\MensajeConsulta;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Illuminate\Support\Str;
use Tests\Modules\Ordenes\Support\Mundo;

/* E2-ORD-01 y E2-ORD-13 · §6.5 «dos vías» y C.5 «La consulta al buscador». */

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    Mundo::fotosDeMentira();
    Mundo::vehiculoEn(1, 'La Loma');
    $this->responder = fn (ConsultaBuscador $consulta, array $datos) => $this->post("/api/v1/ordenes/consultas/{$consulta->uuid}/mensajes", $datos, ['Accept' => 'application/json']);
});

it('la consulta le llega al buscador de la ubicación donde está el vehículo, y no al de otro predio', function (): void {
    $consulta = Mundo::consultaHecha(1, texto: 'Un cliente pregunta por el estéreo. ¿Está y en qué estado?');
    expect($consulta)->estado->toBe(EstadoConsulta::Abierta)->ubicacion_id->toBe(ubicacion('La Loma')->id);

    Mundo::entra('Buscador', 'La Loma');
    $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk()
        ->assertJsonCount(1, 'data.consultas')
        ->assertJsonPath('data.consultas.0.uuid', $consulta->uuid)
        ->assertJsonPath('data.consultas.0.pregunta', 'Un cliente pregunta por el estéreo. ¿Está y en qué estado?')
        ->assertJsonPath('data.consultas.0.vehiculo.rp', 95001)
        ->assertJsonPath('data.consultas.0.pieza.uuid', null);
    $this->getJson("/api/v1/ordenes/consultas/{$consulta->uuid}")->assertOk()->assertJsonCount(1, 'data.mensajes');

    Mundo::entra('Buscador', 'Parque Industrial');
    $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk()->assertJsonCount(0, 'data.consultas');
    $this->getJson("/api/v1/ordenes/consultas/{$consulta->uuid}")->assertNotFound();
});

it('el ida y vuelta queda como un hilo, con la foto y el tiempo de respuesta, y el vendedor se entera una sola vez', function (): void {
    $vendedor = usuarioConRolInicial('Vendedor');
    $consulta = Mundo::consultaHecha(1, vendedor: $vendedor);

    $this->travel(26)->minutes();
    $buscador = Mundo::entra('Buscador', 'La Loma');
    ($this->responder)($consulta, ['texto' => 'Está y funciona. Le falta la perilla del volumen.', 'foto' => Mundo::foto()])
        ->assertCreated()
        ->assertJsonPath('message', 'Respuesta enviada al vendedor.')
        ->assertJsonPath('data.estado', 'respondida')
        ->assertJsonPath('data.minutos_de_respuesta', 26)
        ->assertJsonPath('data.buscador.uuid', $buscador->uuid)
        ->assertJsonCount(2, 'data.mensajes')
        ->assertJsonPath('data.mensajes.1.de_buscador', true)
        ->assertJsonPath('data.mensajes.1.autor.uuid', $buscador->uuid);
    ($this->responder)($consulta, ['texto' => 'Te mando otra de más cerca.'])->assertCreated()->assertJsonPath('data.minutos_de_respuesta', 26);

    Mundo::como($vendedor, 'Centro');
    ($this->responder)($consulta, ['texto' => '¿Tiene el frente desmontable?'])->assertCreated()
        ->assertJsonPath('message', 'Mensaje enviado.')->assertJsonPath('data.mensajes.3.de_buscador', false)->assertJsonPath('data.estado', 'respondida');
    $foto = $this->getJson("/api/v1/ordenes/consultas/{$consulta->uuid}")->assertOk()->json('data.mensajes.1.foto');
    $this->get($foto['url'])->assertOk();

    expect(Mundo::recibieron('consulta_respondida'))->toBe([$vendedor->id])
        ->and(Aviso::query()->where('tipo', 'consulta_respondida')->count())->toBe(1);
});

it('la foto de la consulta solo la ve quien trabaja con órdenes', function (): void {
    $consulta = Mundo::consultaHecha(1);
    Mundo::entra('Buscador', 'La Loma');
    $url = ($this->responder)($consulta, ['foto' => Mundo::foto()])->assertCreated()->json('data.mensajes.1.foto.url');

    Mundo::entra('Facturación', 'Centro');
    $this->get($url, ['Accept' => 'application/json'])->assertForbidden();
});

it('un mensaje lleva texto, foto o las dos cosas: vacío no se manda', function (): void {
    $consulta = Mundo::consultaHecha(1);
    Mundo::entra('Buscador', 'La Loma');

    ($this->responder)($consulta, [])->assertUnprocessable()->assertJsonValidationErrors(['texto', 'foto']);
    ($this->responder)($consulta, ['texto' => '   '])->assertUnprocessable();
    ($this->responder)($consulta, ['foto' => archivoSubido('nota.txt', 'esto no es una foto')])->assertUnprocessable()->assertJsonValidationErrors('foto');

    expect(MensajeConsulta::query()->where('consulta_id', $consulta->id)->count())->toBe(1);
});

it('el vendedor da la consulta por cerrada, y cerrada ya no recibe mensajes', function (): void {
    $vendedor = usuarioConRolInicial('Vendedor');
    $consulta = Mundo::consultaHecha(1, vendedor: $vendedor);

    $this->postJson("/api/v1/ordenes/consultas/{$consulta->uuid}/cerrar")->assertOk()->assertJsonPath('data.estado', 'cerrada');
    $cerrada = $consulta->refresh()->cerrada_at;
    $this->postJson("/api/v1/ordenes/consultas/{$consulta->uuid}/cerrar")->assertOk();
    expect($consulta->refresh()->cerrada_at->eq($cerrada))->toBeTrue();
    ($this->responder)($consulta, ['texto' => 'Otra pregunta'])->assertUnprocessable()->assertJsonPath('errors.regla', 'consulta_cerrada');

    Mundo::entra('Buscador', 'La Loma');
    ($this->responder)($consulta, ['texto' => 'Llegué tarde'])->assertUnprocessable()->assertJsonPath('errors.regla', 'consulta_cerrada');
    $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk()->assertJsonCount(0, 'data.consultas');
});

it('la consulta la cierra el vendedor que la hizo, no otro', function (): void {
    $consulta = Mundo::consultaHecha(1);

    Mundo::como(usuarioConPermisos(['ordenes.consultar', 'ordenes.ver_todas']), 'Centro');
    $this->postJson("/api/v1/ordenes/consultas/{$consulta->uuid}/cerrar")->assertUnprocessable()->assertJsonPath('errors.regla', 'consulta_de_otro');
    ($this->responder)($consulta, ['texto' => 'Me meto'])->assertUnprocessable()->assertJsonPath('errors.regla', 'no_responde_consultas');

    expect($consulta->refresh()->estado)->toBe(EstadoConsulta::Abierta);
});

it('con la respuesta a la vista el vendedor pide el desarme, y la consulta queda cerrada con su orden', function (): void {
    $vendedor = usuarioConRolInicial('Vendedor');
    $pieza = Mundo::pieza(1);
    $consulta = Mundo::consultaHecha(1, $pieza, $vendedor);
    Mundo::entra('Buscador', 'La Loma');
    ($this->responder)($consulta, ['texto' => 'Está entera.'])->assertCreated();

    Mundo::como($vendedor, 'Centro');
    $orden = Mundo::pedir($pieza, ['consulta_uuid' => $consulta->uuid])->assertCreated()->assertJsonPath('data.consulta_uuid', $consulta->uuid)->json('data.uuid');

    $this->getJson("/api/v1/ordenes/consultas/{$consulta->uuid}")->assertOk()->assertJsonPath('data.estado', 'cerrada')->assertJsonPath('data.orden_uuid', $orden);
});

it('el pedido no cierra la consulta de otro vendedor ni la de otro vehículo', function (): void {
    Mundo::vehiculoEn(2, 'La Loma');
    $ajena = Mundo::consultaHecha(1);
    $vendedor = usuarioConRolInicial('Vendedor');
    $deOtroVehiculo = Mundo::consultaHecha(2, vendedor: $vendedor);
    $pieza = Mundo::pieza(1);

    Mundo::pedir($pieza, ['consulta_uuid' => $ajena->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'consulta_de_otro_vehiculo');
    Mundo::pedir($pieza, ['consulta_uuid' => $deOtroVehiculo->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'consulta_de_otro_vehiculo');

    expect($ajena->refresh()->estado)->toBe(EstadoConsulta::Abierta);
});

it('si el vehículo se mueve antes de la respuesta, la consulta lo sigue al buscador de la otra ubicación', function (): void {
    $consulta = Mundo::consultaHecha(1);

    Mundo::vehiculoEn(1, 'Parque Industrial');

    expect($consulta->refresh()->ubicacion_id)->toBe(ubicacion('Parque Industrial')->id);
    Mundo::entra('Buscador', 'Parque Industrial');
    $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk()->assertJsonPath('data.consultas.0.uuid', $consulta->uuid);
    Mundo::entra('Buscador', 'La Loma');
    $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk()->assertJsonCount(0, 'data.consultas');
});

it('reenviar la misma consulta no la duplica, y no se consulta por la pieza de otro vehículo', function (): void {
    Mundo::vehiculoEn(2, 'La Loma');
    $deOtro = Mundo::pieza(2);
    Mundo::entra('Vendedor', 'Centro');
    $datos = ['uuid' => (string) Str::uuid7(), 'caso_uuid' => casoConId(1)->uuid, 'pieza_catalogo_uuid' => PiezaCatalogo::factory()->create()->uuid, 'texto' => '¿Tiene la rejilla?'];

    $this->postJson('/api/v1/ordenes/consultas', $datos)->assertCreated();
    $this->postJson('/api/v1/ordenes/consultas', $datos)->assertCreated();
    $this->postJson('/api/v1/ordenes/consultas', [...$datos, 'uuid' => (string) Str::uuid7(), 'pieza_uuid' => $deOtro->uuid])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_de_otro_vehiculo');
    $this->postJson('/api/v1/ordenes/consultas', [...$datos, 'uuid' => (string) Str::uuid7(), 'texto' => ''])->assertUnprocessable()->assertJsonValidationErrors('texto');

    expect(ConsultaBuscador::query()->count())->toBe(1)->and(MensajeConsulta::query()->count())->toBe(1);
});

it('no se consulta por un vehículo que todavía no está en ningún lugar: no hay buscador que la reciba', function (): void {
    casoConId(7, 95007);
    Mundo::entra('Vendedor', 'Centro');

    $this->postJson('/api/v1/ordenes/consultas', ['uuid' => (string) Str::uuid7(), 'caso_uuid' => casoConId(7)->uuid, 'pieza_catalogo_uuid' => PiezaCatalogo::factory()->create()->uuid, 'texto' => '¿Está?'])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_sin_ubicacion');
});

it('el vendedor ve sus consultas y filtra las que esperan respuesta', function (): void {
    $vendedor = usuarioConRolInicial('Vendedor');
    $abierta = Mundo::consultaHecha(1, vendedor: $vendedor);
    $cerrada = Mundo::consultaHecha(1, vendedor: $vendedor);
    $this->postJson("/api/v1/ordenes/consultas/{$cerrada->uuid}/cerrar")->assertOk();
    Mundo::consultaHecha(1);

    Mundo::como($vendedor, 'Centro');
    $this->getJson('/api/v1/ordenes/consultas')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 2);
    $this->getJson('/api/v1/ordenes/consultas?estado=abierta')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $abierta->uuid);
});

it('el buscador confirma la pieza sugerida al ir a verla, desde la consulta y solo esa', function (): void {
    $sugerida = Mundo::pieza(1, confirmacion: ConfirmacionPieza::Sugerida);
    $otra = Mundo::pieza(1, confirmacion: ConfirmacionPieza::Sugerida);
    $consulta = Mundo::consultaHecha(1, $sugerida);

    $buscador = Mundo::entra('Buscador', 'La Loma');
    $this->getJson("/api/v1/ordenes/consultas/{$consulta->uuid}")->assertOk()->assertJsonPath('data.pieza.a_confirmar', true);
    $this->postJson("/api/v1/ordenes/consultas/{$consulta->uuid}/confirmar-pieza")->assertOk()
        ->assertJsonPath('message', 'Pieza confirmada en el stock.')->assertJsonPath('data.pieza.a_confirmar', false);
    $this->postJson("/api/v1/ordenes/consultas/{$consulta->uuid}/confirmar-pieza")->assertOk()->assertJsonPath('message', 'La pieza ya estaba confirmada.');

    expect($sugerida->refresh())->confirmacion->toBe(ConfirmacionPieza::Confirmada)->confirmada_por->toBe($buscador->id)
        ->and($otra->refresh()->confirmacion)->toBe(ConfirmacionPieza::Sugerida)
        ->and($consulta->refresh()->estado)->toBe(EstadoConsulta::Abierta);
});

it('no hay nada que confirmar si la consulta es por una pieza que no estaba cargada, ni lo confirma quien no la ve', function (): void {
    $sinPieza = Mundo::consultaHecha(1);
    $sugerida = Mundo::pieza(1, confirmacion: ConfirmacionPieza::Sugerida);
    $conPieza = Mundo::consultaHecha(1, $sugerida);
    $this->postJson("/api/v1/ordenes/consultas/{$conPieza->uuid}/confirmar-pieza")->assertForbidden();

    Mundo::entra('Buscador', 'La Loma');
    $this->postJson("/api/v1/ordenes/consultas/{$sinPieza->uuid}/confirmar-pieza")->assertUnprocessable()->assertJsonPath('errors.regla', 'consulta_sin_pieza');
    Mundo::entra('Buscador', 'Parque Industrial');
    $this->postJson("/api/v1/ordenes/consultas/{$conPieza->uuid}/confirmar-pieza")->assertNotFound();

    expect($sugerida->refresh()->confirmacion)->toBe(ConfirmacionPieza::Sugerida);
});
