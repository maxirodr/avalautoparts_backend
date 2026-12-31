<?php

declare(strict_types=1);

use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Illuminate\Support\Str;
use Tests\Modules\Ordenes\Support\Mundo;

/*
| Permisos (403) y alcance (404) de cada endpoint de Órdenes (CONTRIBUTING «Seguridad», matriz de roles).
| Los permisos salen de la matriz: ningún test nombra un rol para decidir qué se puede.
*/

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    Mundo::vehiculoEn(1, 'La Loma');
    $this->vendedor = usuarioConRolInicial('Vendedor');
    $this->pieza = Mundo::pieza(1);
    $this->orden = Mundo::ordenPedida($this->pieza, $this->vendedor);
    $this->consulta = Mundo::consultaHecha(1, vendedor: $this->vendedor);

    /** Cada endpoint del módulo: [método, ruta, cuerpo]. */
    $this->endpoints = fn (): array => [
        'consultas.store' => ['post', '/api/v1/ordenes/consultas', ['uuid' => (string) Str::uuid7(), 'caso_uuid' => casoConId(1)->uuid, 'pieza_catalogo_uuid' => PiezaCatalogo::query()->value('uuid'), 'texto' => '¿Está?']],
        'consultas.index' => ['get', '/api/v1/ordenes/consultas', []],
        'consultas.show' => ['get', "/api/v1/ordenes/consultas/{$this->consulta->uuid}", []],
        'consultas.mensajes.store' => ['post', "/api/v1/ordenes/consultas/{$this->consulta->uuid}/mensajes", ['texto' => 'Voy a ver.']],
        'consultas.confirmar-pieza' => ['post', "/api/v1/ordenes/consultas/{$this->consulta->uuid}/confirmar-pieza", []],
        'consultas.cerrar' => ['post', "/api/v1/ordenes/consultas/{$this->consulta->uuid}/cerrar", []],
        'trabajo' => ['get', '/api/v1/ordenes/trabajo-del-dia', []],
        'pedido.opciones' => ['get', '/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid, []],
        'store' => ['post', '/api/v1/ordenes', ['uuid' => (string) Str::uuid7(), 'pieza_uuid' => Mundo::pieza(1)->uuid]],
        'index' => ['get', '/api/v1/ordenes', []],
        'show' => ['get', "/api/v1/ordenes/{$this->orden->uuid}", []],
        'tomar' => ['post', "/api/v1/ordenes/{$this->orden->uuid}/tomar", []],
        'rechazar' => ['post', "/api/v1/ordenes/{$this->orden->uuid}/rechazar", ['motivo' => 'no_era']],
        'lista' => ['post', "/api/v1/ordenes/{$this->orden->uuid}/lista", []],
        'personas' => ['get', '/api/v1/ordenes/personas-que-desarman', []],
        'reasignar' => ['post', "/api/v1/ordenes/{$this->orden->uuid}/reasignar", ['persona_uuid' => null]],
        'movimientos.index' => ['get', '/api/v1/ordenes/movimientos', []],
        'mas-desarmados' => ['get', '/api/v1/ordenes/mas-desarmados', []],
        'movimientos.tomar' => ['post', '/api/v1/ordenes/movimientos/'.Str::uuid7().'/tomar', []],
        'logistica.vehiculos' => ['get', '/api/v1/ordenes/logistica/vehiculos?casos[]='.casoConId(1)->uuid, []],
        'logistica.desarme-interior' => ['post', '/api/v1/ordenes/logistica/vehiculos/'.casoConId(1)->uuid.'/desarme-interior', []],
    ];
    $this->llamar = fn (string $nombre) => $this->json(...($this->endpoints)()[$nombre]);
});

it('cada endpoint de órdenes está en la lista de este test', function (): void {
    $rutas = collect(app('router')->getRoutes()->getRoutes())
        ->map(fn ($ruta): string => (string) $ruta->getName())
        ->filter(fn (string $nombre): bool => str_starts_with($nombre, 'ordenes.'))
        ->map(fn (string $nombre): string => Str::after($nombre, 'ordenes.'))->sort()->values()->all();

    expect(collect(($this->endpoints)())->keys()->sort()->values()->all())->toBe($rutas);
});

it('sin sesión no se entra a ningún endpoint de órdenes', function (): void {
    $this->app['auth']->forgetGuards();

    foreach (array_keys(($this->endpoints)()) as $nombre) {
        expect(($this->llamar)($nombre)->status())->toBe(401, $nombre);
    }
});

it('sin el permiso de la matriz, cada endpoint responde 403', function (): void {
    // Tiene sesión y permisos de otros módulos, ninguno de órdenes ni el de confirmar piezas.
    Mundo::como(usuarioConPermisos(['stock.consultar', 'casos.ver', 'facturacion.cobrar']), 'La Loma');

    foreach (array_keys(($this->endpoints)()) as $nombre) {
        expect(($this->llamar)($nombre)->status())->toBe(403, $nombre);
    }
    expect($this->orden->refresh()->estado)->toBe(EstadoOrden::Pedida)->and(OrdenDesarme::query()->count())->toBe(1);
});

it('con su permiso de la matriz, cada persona hace lo suyo', function (array $permisos, string $sucursal, array $permitidos): void {
    Mundo::como(usuarioConPermisos($permisos), $sucursal);

    foreach (array_keys(($this->endpoints)()) as $nombre) {
        $estado = ($this->llamar)($nombre)->status();
        in_array($nombre, $permitidos, true)
            ? expect($estado)->toBeIn([200, 201, 404, 422], "{$nombre} debería estar permitido")
            : expect($estado)->toBe(403, "{$nombre} debería estar prohibido");
    }
})->with([
    'quien consulta al buscador' => [['ordenes.consultar'], 'Centro', ['consultas.store', 'consultas.index', 'consultas.show', 'consultas.mensajes.store', 'consultas.cerrar', 'pedido.opciones']],
    'quien pide el desarme' => [['ordenes.crear'], 'Centro', ['pedido.opciones', 'store']],
    'quien ve sus órdenes' => [['ordenes.ver_propias'], 'Centro', ['index', 'show']],
    'quien ve todas' => [['ordenes.ver_todas'], 'Centro', ['consultas.index', 'consultas.show', 'index', 'show', 'movimientos.index', 'mas-desarmados', 'logistica.vehiculos']],
    'quien toma y cierra órdenes' => [['ordenes.trabajar'], 'La Loma', ['trabajo', 'index', 'show', 'tomar', 'lista']],
    'quien rechaza' => [['ordenes.rechazar'], 'La Loma', ['index', 'show', 'rechazar']],
    'quien responde consultas' => [['ordenes.responder_consulta'], 'La Loma', ['consultas.index', 'consultas.show', 'consultas.mensajes.store', 'trabajo']],
    'quien confirma piezas' => [['stock.confirmar_pieza'], 'La Loma', ['consultas.confirmar-pieza']],
    'quien reasigna' => [['ordenes.reasignar'], 'Centro', ['personas', 'reasignar']],
    'quien organiza los movimientos' => [['casos.logistica'], 'La Loma', ['mas-desarmados', 'logistica.vehiculos']],
    // E2-CAS-01: mandar a desarmar es otro casillero que ver la pantalla.
    'quien manda a desarmar' => [['casos.mandar_desarmar'], 'La Loma', ['logistica.vehiculos', 'logistica.desarme-interior']],
    // E2-IDE-01: quien resuelve un pedido de autorización abre la ficha de esa orden (404 si no espera nada suyo).
    'quien autoriza la prioridad' => [['ordenes.autorizar_prioridad'], 'Centro', ['show']],
    'quien autoriza excepciones del trámite' => [['tramites.autorizar_excepcion'], 'Centro', ['show']],
    'quien aprueba ajustes de stock' => [['stock.aprobar_ajuste'], 'Centro', ['show']],
    'quien mueve los vehículos' => [['ordenes.mover_vehiculo'], 'La Loma', ['movimientos.index', 'movimientos.tomar']],
]);

it('el vendedor no ve las órdenes ni las consultas de otro vendedor: responden como si no existieran', function (): void {
    Mundo::entra('Vendedor', 'Centro');

    $this->getJson('/api/v1/ordenes')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/ordenes/{$this->orden->uuid}")->assertNotFound();
    $this->getJson('/api/v1/ordenes/consultas')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/ordenes/consultas/{$this->consulta->uuid}")->assertNotFound();
    $this->postJson("/api/v1/ordenes/consultas/{$this->consulta->uuid}/mensajes", ['texto' => 'Me meto'])->assertNotFound();
    $this->postJson("/api/v1/ordenes/consultas/{$this->consulta->uuid}/cerrar")->assertNotFound();

    Mundo::como($this->vendedor, 'Centro');
    $this->getJson('/api/v1/ordenes')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $this->orden->uuid);
    $this->getJson("/api/v1/ordenes/{$this->orden->uuid}")->assertOk();
});

it('quien trabaja en otra ubicación no ve ni toca la orden ni la consulta', function (string $rol): void {
    Mundo::parametro(App\Modules\Ordenes\Contracts\OrdenesParametro::RechazoRequiereTomar, false);
    Mundo::entra($rol, 'Parque Industrial');

    $this->getJson('/api/v1/ordenes')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/ordenes/{$this->orden->uuid}")->assertNotFound();
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/tomar")->assertNotFound();
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/lista")->assertNotFound();
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/rechazar", ['motivo' => 'no_era'])->assertNotFound();

    expect($this->orden->refresh()->estado)->toBe(EstadoOrden::Pedida);
})->with(['Predio', 'Buscador']);

it('quien entró sin elegir sucursal no recibe las órdenes de ningún predio', function (): void {
    Mundo::entra('Predio');

    $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk()->assertJsonCount(0, 'data.ordenes');
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/tomar")->assertNotFound();
});

it('supervisión ve todas las órdenes y consultas, de cualquier vendedor y ubicación, y filtra abiertas y cerradas', function (): void {
    Mundo::vehiculoEn(2, 'Parque Industrial');
    $otra = Mundo::ordenPedida(Mundo::pieza(2));
    Mundo::tomada($otra);
    $this->postJson("/api/v1/ordenes/{$otra->uuid}/lista")->assertOk();

    Mundo::entra('Supervisión y dirección', 'Centro');
    $this->getJson('/api/v1/ordenes')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 2);
    $this->getJson('/api/v1/ordenes?estado=abiertas')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $this->orden->uuid);
    $this->getJson('/api/v1/ordenes?estado=cerradas')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $otra->uuid);
    $this->getJson("/api/v1/ordenes/consultas/{$this->consulta->uuid}")->assertOk();
    // Ve, pero el trabajo del predio no es suyo.
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/tomar")->assertForbidden();
});

it('el perfil de solo lectura ve las órdenes y no modifica nada', function (): void {
    Mundo::entra('Solo lectura', 'Centro');

    $this->getJson('/api/v1/ordenes')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/ordenes/{$this->orden->uuid}")->assertOk();
    foreach (['consultas.store', 'consultas.mensajes.store', 'consultas.cerrar', 'consultas.confirmar-pieza', 'store', 'tomar', 'rechazar', 'lista', 'reasignar'] as $nombre) {
        expect(($this->llamar)($nombre)->status())->toBe(403, $nombre);
    }
    expect(ConsultaBuscador::query()->count())->toBe(1)->and(OrdenDesarme::query()->count())->toBe(1);
});

it('los roles de arranque quedan como dice la matriz: el buscador no pide desarmes y el vendedor no los toma', function (): void {
    Mundo::entra('Buscador', 'La Loma');
    expect(($this->llamar)('store')->status())->toBe(403)
        ->and(($this->llamar)('pedido.opciones')->status())->toBe(403)
        ->and(($this->llamar)('consultas.store')->status())->toBe(403);

    Mundo::como($this->vendedor, 'Centro');
    expect(($this->llamar)('tomar')->status())->toBe(403)
        ->and(($this->llamar)('rechazar')->status())->toBe(403)
        ->and(($this->llamar)('trabajo')->status())->toBe(403);
});
