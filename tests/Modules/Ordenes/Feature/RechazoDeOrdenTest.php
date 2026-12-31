<?php

declare(strict_types=1);

use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Identidad\Contracts\EstadoAutorizacion;
use App\Modules\Identidad\Domain\Models\Autorizacion;
use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Enums\EstadoAjusteDeStock;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\RechazoOrden;
use App\Modules\Stock\Contracts\AjusteDeStockPorRechazo;
use App\Modules\Stock\Contracts\DesarmeDePiezas;
use App\Modules\Stock\Domain\Enums\EstadoFaltante;
use App\Modules\Stock\Domain\Enums\OrigenAjusteStock;
use App\Modules\Stock\Domain\Enums\OrigenFaltante;
use App\Modules\Stock\Domain\Enums\ResolucionFaltante;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Enums\TipoAjusteStock;
use App\Modules\Stock\Domain\Models\AjusteStock;
use App\Modules\Stock\Domain\Models\Faltante;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use Illuminate\Support\Str;
use Tests\Modules\Ordenes\Support\Mundo;

/* E2-ORD-04 y E2-IDE-01 · §6.5 «la rechaza con un motivo obligatorio» y C.5 «El rechazo, con motivo obligatorio». */

const AJUSTE = 'ajuste_stock_rechazo';

const MOTIVO_AJUSTE_PENDIENTE = 'Esta pieza tiene un ajuste de stock esperando la aprobación de un superior: no se puede volver a pedir hasta que se resuelva.';

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    Mundo::fotosDeMentira();
    Mundo::vehiculoEn(1, 'La Loma');
    $this->vendedor = usuarioConRolInicial('Vendedor');
    $this->pieza = Mundo::pieza(1);
    $this->orden = Mundo::ordenPedida($this->pieza, $this->vendedor);
    $this->rechazar = fn (array $datos) => $this->post("/api/v1/ordenes/{$this->orden->uuid}/rechazar", $datos, ['Accept' => 'application/json']);
});

it('el rechazo siempre lleva su motivo: sin motivo no se rechaza, y «otro» pide contarlo', function (): void {
    Mundo::tomada($this->orden);

    ($this->rechazar)([])->assertUnprocessable()->assertJsonValidationErrors('motivo');
    ($this->rechazar)(['motivo' => 'porque sí'])->assertUnprocessable()->assertJsonValidationErrors('motivo');
    ($this->rechazar)(['motivo' => 'otro'])->assertUnprocessable()->assertJsonValidationErrors('comentario');
    ($this->rechazar)(['motivo' => 'otro', 'comentario' => '   '])->assertUnprocessable();

    expect($this->orden->refresh()->estado)->toBe(EstadoOrden::EnDesarme)->and(RechazoOrden::query()->exists())->toBeFalse();
});

it('para rechazarla primero hay que tomarla e ir a verla; el cliente puede sacar esa exigencia', function (): void {
    Mundo::entra('Predio', 'La Loma');
    ($this->rechazar)(['motivo' => 'no_era'])->assertUnprocessable()->assertJsonPath('errors.regla', 'orden_sin_tomar');

    Mundo::parametro(OrdenesParametro::RechazoRequiereTomar, false);
    $desarmador = Mundo::entra('Predio', 'La Loma');
    ($this->rechazar)(['motivo' => 'no_era'])->assertOk()->assertJsonPath('data.estado', 'rechazada')->assertJsonPath('data.asignada_a.uuid', $desarmador->uuid);
});

it('rechazada porque no era la pieza pedida: el vendedor se entera del motivo y el stock no se toca', function (): void {
    Mundo::tomada($this->orden);

    ($this->rechazar)(['motivo' => 'no_era', 'comentario' => 'Pidieron la izquierda y el auto tiene la derecha.'])->assertOk()
        ->assertJsonPath('data.estado', 'rechazada')->assertJsonPath('data.abierta', false)
        ->assertJsonPath('data.rechazo.motivo', 'no_era')
        ->assertJsonPath('data.rechazo.motivo_etiqueta', 'No era la pieza pedida')
        ->assertJsonPath('data.rechazo.comentario', 'Pidieron la izquierda y el auto tiene la derecha.')
        ->assertJsonPath('data.rechazo.corrige_stock', false)->assertJsonPath('data.rechazo.ajuste', null);

    expect(Mundo::recibieron('orden_rechazada'))->toBe([$this->vendedor->id])
        ->and(Aviso::query()->where('tipo', 'orden_rechazada')->sole()->cuerpo)->toContain('No era la pieza pedida')->toContain('Pidieron la izquierda')
        ->and(Autorizacion::query()->exists())->toBeFalse()
        ->and($this->pieza->refresh()->situacion)->toBe(SituacionPieza::Puesta);

    // Cerrada la orden, la pieza se puede volver a pedir.
    Mundo::como($this->vendedor, 'Centro');
    Mundo::pedir($this->pieza)->assertCreated();
});

it('si la pieza estaba rota o no está en el vehículo, el stock queda por corregir y espera a un superior', function (string $motivo): void {
    Mundo::tomada($this->orden, 'Buscador');

    $pedido = ($this->rechazar)(['motivo' => $motivo, 'comentario' => 'Está doblado en el lomo, no sirve para vender.'])->assertOk()
        ->assertJsonPath('data.rechazo.corrige_stock', true)->assertJsonPath('data.rechazo.ajuste', 'pendiente')
        ->assertJsonPath('data.rechazo.ajuste_etiqueta', 'Corrige el stock · espera aprobación')
        ->json('data.rechazo.autorizacion_uuid');

    $autorizacion = Mundo::autorizacion($this->orden, AJUSTE);
    expect($autorizacion)->uuid->toBe($pedido)->estado->toBe(EstadoAutorizacion::Pendiente)
        ->and($autorizacion->motivo_solicitud)->toContain('Está doblado en el lomo')
        ->and($this->pieza->refresh()->situacion)->toBe(SituacionPieza::Puesta);
    // Mientras tanto figura en el control de faltantes de Stock, esperando aprobación (C.4).
    expect(Faltante::query()->sole())->pieza_id->toBe($this->pieza->id)->origen->toBe(OrigenFaltante::RechazoOrden)
        ->estado->toBe(EstadoFaltante::EsperandoAprobacion)->el_sistema_decia->toBe('En el vehículo')
        ->and(AjusteStock::query()->count())->toBe(0);
    // H-BUS-09 / H-PRE-16: quien rechaza no aplica el ajuste de su rechazo.
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertForbidden();
    expect($this->pieza->refresh()->situacion)->toBe(SituacionPieza::Puesta);
})->with(['rota', 'no_esta']);

it('cuando el superior aprueba el ajuste, la pieza deja de figurar en el vehículo y queda registrado con su autorización', function (): void {
    Mundo::tomada($this->orden);
    $pedido = ($this->rechazar)(['motivo' => 'rota'])->assertOk()->json('data.rechazo.autorizacion_uuid');

    $supervisor = Mundo::entra('Supervisión y dirección', 'Centro');
    $this->getJson('/api/v1/identidad/autorizaciones/pendientes')->assertOk()->assertJsonPath('data.0.uuid', $pedido);
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertOk();

    $autorizacion = Mundo::autorizacion($this->orden, AJUSTE);
    $historia = PiezaHistorial::query()->where(['pieza_id' => $this->pieza->id, 'referencia_tipo' => 'rechazo_orden', 'maquina' => 'situacion'])->sole();
    $ajuste = AjusteStock::query()->sole();
    expect($this->pieza->refresh()->situacion)->toBe(SituacionPieza::DadaDeBaja)
        ->and($historia)->referencia_id->toBe($this->orden->uuid)->autorizacion_id->toBe($autorizacion->id)->created_by->toBe($supervisor->id)
        ->and($historia->motivo)->toBe('Baja del stock: La pieza estaba rota')
        // El ajuste queda en las tablas de Stock con su autorización, y la diferencia, resuelta.
        ->and($ajuste)->pieza_id->toBe($this->pieza->id)->tipo->toBe(TipoAjusteStock::Baja)->origen->toBe(OrigenAjusteStock::RechazoOrden)
        ->autorizacion_id->toBe($autorizacion->id)->aplicado_por->toBe($supervisor->id)
        ->and($ajuste->aplicado_at)->not->toBeNull()
        ->and(Faltante::query()->sole())->estado->toBe(EstadoFaltante::Resuelto)->resolucion->toBe(ResolucionFaltante::Baja)
        ->ajuste_stock_id->toBe($ajuste->id)->resuelto_por->toBe($supervisor->id)
        ->and(RechazoOrden::query()->sole()->ajuste)->toBe(EstadoAjusteDeStock::Aplicado);
    $this->getJson("/api/v1/ordenes/{$this->orden->uuid}")->assertOk()->assertJsonPath('data.rechazo.ajuste', 'aplicado');
    // La pieza dada de baja ya no se puede pedir.
    Mundo::como($this->vendedor, 'Centro');
    Mundo::pedir($this->pieza)->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_no_esta_en_el_vehiculo');
});

it('si el superior no aprueba el ajuste, la pieza sigue figurando en el vehículo', function (): void {
    Mundo::tomada($this->orden);
    $pedido = ($this->rechazar)(['motivo' => 'no_esta'])->assertOk()->json('data.rechazo.autorizacion_uuid');

    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/rechazar", ['motivo' => 'La vi yo: está en el baúl.'])->assertOk();

    expect($this->pieza->refresh()->situacion)->toBe(SituacionPieza::Puesta)
        ->and(RechazoOrden::query()->sole()->ajuste)->toBe(EstadoAjusteDeStock::NoAprobado)
        ->and($this->orden->refresh()->estado)->toBe(EstadoOrden::Rechazada)
        ->and(PiezaHistorial::query()->where(['referencia_tipo' => 'rechazo_orden', 'maquina' => 'situacion'])->exists())->toBeFalse()
        ->and(AjusteStock::query()->count())->toBe(0)
        ->and(Faltante::query()->sole())->estado->toBe(EstadoFaltante::Resuelto)->resolucion->toBe(ResolucionFaltante::Aparecio)
        ->nota->toBe('La vi yo: está en el baúl.');
});

it('mientras el ajuste espera a un superior la pieza no se vuelve a pedir, y el formulario del pedido dice por qué', function (): void {
    Mundo::tomada($this->orden);
    ($this->rechazar)(['motivo' => 'rota'])->assertOk();
    $otra = Mundo::pieza(1);

    Mundo::como($this->vendedor, 'Centro');
    Mundo::pedir($this->pieza)->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_con_ajuste_pendiente')
        ->assertJsonPath('errors.detalle', MOTIVO_AJUSTE_PENDIENTE);

    $piezas = collect($this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()->json('data.piezas'))->keyBy('uuid');
    expect($piezas[$this->pieza->uuid])->toMatchArray(['ya_pedida' => false, 'ajuste_pendiente' => true, 'pedible' => false, 'motivo_no_pedible' => MOTIVO_AJUSTE_PENDIENTE])
        ->and($piezas[$otra->uuid])->toMatchArray(['ya_pedida' => false, 'ajuste_pendiente' => false, 'pedible' => true, 'motivo_no_pedible' => null])
        ->and(OrdenDesarme::query()->where('pieza_id', $this->pieza->id)->count())->toBe(1);
});

it('si el superior no aprueba el ajuste (la pieza apareció), se puede volver a pedir', function (): void {
    Mundo::tomada($this->orden);
    $pedido = ($this->rechazar)(['motivo' => 'no_esta'])->assertOk()->json('data.rechazo.autorizacion_uuid');
    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/rechazar", ['motivo' => 'Está en el baúl.'])->assertOk();

    Mundo::como($this->vendedor, 'Centro');
    $piezas = collect($this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()->json('data.piezas'))->keyBy('uuid');
    expect($piezas[$this->pieza->uuid])->toMatchArray(['ajuste_pendiente' => false, 'pedible' => true, 'motivo_no_pedible' => null]);
    Mundo::pedir($this->pieza)->assertCreated()->assertJsonPath('data.estado', 'pedida');
});

it('si el superior aprueba el ajuste, la pieza sale del formulario del pedido: ya no está en el vehículo', function (): void {
    Mundo::tomada($this->orden);
    $pedido = ($this->rechazar)(['motivo' => 'rota'])->assertOk()->json('data.rechazo.autorizacion_uuid');
    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertOk();

    Mundo::como($this->vendedor, 'Centro');
    $this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()->assertJsonCount(0, 'data.piezas');
    Mundo::pedir($this->pieza)->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_no_esta_en_el_vehiculo');
});

it('la pieza con una orden abierta figura no pedible con su motivo', function (): void {
    Mundo::como($this->vendedor, 'Centro');

    $this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()
        ->assertJsonPath('data.piezas.0.ya_pedida', true)->assertJsonPath('data.piezas.0.pedible', false)
        ->assertJsonPath('data.piezas.0.motivo_no_pedible', 'Esa pieza ya tiene una orden de desarme abierta.');
});

it('el ajuste no se aplica si la pieza ya no está puesta en el vehículo: el pedido sigue esperando', function (): void {
    Mundo::tomada($this->orden);
    $pedido = ($this->rechazar)(['motivo' => 'rota'])->assertOk()->json('data.rechazo.autorizacion_uuid');
    app(DesarmeDePiezas::class)->desarmada($this->pieza->uuid, (string) Str::uuid7(), null);

    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_no_esta_puesta');

    expect(Mundo::autorizacion($this->orden, AJUSTE)->estado)->toBe(EstadoAutorizacion::Pendiente)
        ->and($this->pieza->refresh()->situacion)->toBe(SituacionPieza::Desarmada)
        ->and(RechazoOrden::query()->sole()->ajuste)->toBe(EstadoAjusteDeStock::Pendiente);
});

it('rechazarla dos veces no duplica el rechazo, el pedido de ajuste ni el aviso', function (): void {
    Mundo::tomada($this->orden);

    ($this->rechazar)(['motivo' => 'rota'])->assertOk();
    ($this->rechazar)(['motivo' => 'no_era'])->assertOk()->assertJsonPath('data.rechazo.motivo', 'rota');

    expect(RechazoOrden::query()->count())->toBe(1)
        ->and(Autorizacion::query()->where('tipo', AJUSTE)->count())->toBe(1)
        ->and(Aviso::query()->where('tipo', 'orden_rechazada')->count())->toBe(1);
});

it('la rechaza quien la tomó, no otra persona', function (): void {
    Mundo::tomada($this->orden);

    Mundo::entra('Buscador', 'La Loma');
    ($this->rechazar)(['motivo' => 'rota'])->assertUnprocessable()->assertJsonPath('errors.regla', 'orden_de_otro');

    expect($this->orden->refresh()->estado)->toBe(EstadoOrden::EnDesarme);
});

it('no se rechaza una orden que ya está lista', function (): void {
    Mundo::tomada($this->orden);
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/lista")->assertOk();

    ($this->rechazar)(['motivo' => 'rota'])->assertUnprocessable()->assertJsonPath('errors.regla', 'orden_cerrada');
});

it('la foto del rechazo es opcional; si el cliente la exige, sin foto no se rechaza', function (): void {
    Mundo::tomada($this->orden);
    Mundo::parametro(OrdenesParametro::RechazoFotoObligatoria, true);

    ($this->rechazar)(['motivo' => 'no_era'])->assertUnprocessable()->assertJsonPath('errors.regla', 'rechazo_sin_foto');
    $foto = ($this->rechazar)(['motivo' => 'no_era', 'foto' => Mundo::foto()])->assertOk()->json('data.rechazo.foto');

    Mundo::como($this->vendedor, 'Centro');
    $this->get($foto['url'])->assertOk();
});

it('la aprobación del ajuste por rechazo no se puede apagar: el documento la exige siempre', function (): void {
    $this->actingAs(usuarioConPermisos(['parametros.editar']));
    $this->getJson('/api/v1/identidad/autorizaciones/tipos')->assertOk()
        ->assertJsonFragment(['tipo' => AJUSTE, 'accion' => 'Corregir el stock por el rechazo de una orden', 'requiere' => true, 'se_puede_desactivar' => false]);

    $this->putJson('/api/v1/identidad/autorizaciones/tipos/'.AJUSTE, ['requiere' => false])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'autorizacion_obligatoria');
});

it('el control de faltantes de Stock muestra el ajuste que espera y supervisión no lo resuelve por ahí', function (): void {
    Mundo::tomada($this->orden);
    ($this->rechazar)(['motivo' => 'no_esta'])->assertOk();
    $faltante = Faltante::query()->sole();

    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->getJson('/api/v1/stock/faltantes')->assertOk()
        ->assertJsonPath('data.0.uuid', $faltante->uuid)->assertJsonPath('data.0.origen', 'rechazo_orden')->assertJsonPath('data.0.estado', 'esperando_aprobacion');
    $this->postJson("/api/v1/stock/faltantes/{$faltante->uuid}/resolucion", ['resolucion' => 'baja'])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'faltante_espera_aprobacion');
});

it('el control de faltantes lleva hasta la aprobación del ajuste: trae el pedido y dice si quien mira lo puede resolver', function (): void {
    // Quien rechaza tiene, además, el casillero que aprueba ajustes: igual no aprueba el suyo.
    $rechaza = Mundo::como(usuarioConPermisos(['ordenes.trabajar', 'ordenes.rechazar', 'stock.aprobar_ajuste', 'stock.resolver_faltante']), 'La Loma');
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/tomar")->assertOk();
    $pedido = ($this->rechazar)(['motivo' => 'rota'])->assertOk()->json('data.rechazo.autorizacion_uuid');
    expect($pedido)->toBeString()->and(Faltante::query()->sole())->autorizacion_uuid->toBe($pedido)->created_by->toBe($rechaza->id);

    $this->getJson('/api/v1/stock/faltantes')->assertOk()
        ->assertJsonPath('data.0.autorizacion_uuid', $pedido)->assertJsonPath('data.0.puede_resolver_ajuste', false);
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertForbidden();

    // Quien mira sin el casillero que aprueba ajustes lo ve, pero no lo resuelve.
    Mundo::entra('Solo lectura', 'Centro');
    $this->getJson('/api/v1/stock/faltantes')->assertOk()
        ->assertJsonPath('data.0.autorizacion_uuid', $pedido)->assertJsonPath('data.0.puede_resolver_ajuste', false);

    // El superior: ve el pedido, puede resolverlo y lo hace en la autorización común, sin otra ruta.
    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->getJson('/api/v1/stock/faltantes')->assertOk()
        ->assertJsonPath('data.0.autorizacion_uuid', $pedido)->assertJsonPath('data.0.puede_resolver_ajuste', true);
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertOk();
    expect($this->pieza->refresh()->situacion)->toBe(SituacionPieza::DadaDeBaja);
});

it('resuelto el ajuste desde la autorización, el control de faltantes ya no ofrece aprobarlo', function (bool $aprueba): void {
    Mundo::tomada($this->orden);
    $pedido = ($this->rechazar)(['motivo' => 'no_esta'])->assertOk()->json('data.rechazo.autorizacion_uuid');

    Mundo::entra('Supervisión y dirección', 'Centro');
    $aprueba
        ? $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertOk()
        : $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/rechazar", ['motivo' => 'Apareció.'])->assertOk();

    $this->getJson('/api/v1/stock/faltantes')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/stock/faltantes?estado=resueltos')->assertOk()
        ->assertJsonPath('data.0.estado', 'resuelto')->assertJsonPath('data.0.resolucion', $aprueba ? 'baja' : 'aparecio')
        ->assertJsonPath('data.0.autorizacion_uuid', null)->assertJsonPath('data.0.puede_resolver_ajuste', false);
})->with(['lo aprueba' => true, 'no lo aprueba' => false]);

it('Stock no anota dos diferencias abiertas para la misma pieza aunque le llegue el rechazo de otra orden', function (): void {
    $rechaza = Mundo::tomada($this->orden);
    ($this->rechazar)(['motivo' => 'no_esta'])->assertOk();

    // Por la pantalla ya no se llega (la pieza no se vuelve a pedir mientras espera); el contrato igual lo sostiene.
    app(AjusteDeStockPorRechazo::class)->pedir($this->pieza->uuid, (string) Str::uuid7(), 'La pieza estaba rota', $rechaza->id);

    // Una pieza tiene una sola diferencia abierta a la vez (control de faltantes, §6.4).
    expect(Faltante::query()->count())->toBe(1);
});
