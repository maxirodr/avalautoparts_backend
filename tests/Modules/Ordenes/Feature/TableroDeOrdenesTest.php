<?php

declare(strict_types=1);

use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenHistorial;
use Carbon\CarbonImmutable;
use Tests\Modules\Ordenes\Support\Mundo;

/*
| E2-ORD-08 · §6.5 y C.5 «Tablero de órdenes»: cada vendedor ve las suyas y el supervisor todas; el supervisor reasigna
| la que se trabó; cuando una pieza lleva demasiado tiempo esperando, el aviso le llega al vendedor que la pidió.
*/

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    Mundo::vehiculoEn(1, 'La Loma');
    $this->vendedor = usuarioConRolInicial('Vendedor');
    $this->orden = Mundo::ordenPedida(Mundo::pieza(1), $this->vendedor);
    $this->reasignar = fn (?string $personaUuid) => $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/reasignar", ['persona_uuid' => $personaUuid]);
});

it('el supervisor le pasa una orden sin tomar a una persona puntual: solo ella la ve y recibe el aviso', function (): void {
    $elegido = usuarioConRolInicial('Predio');
    Mundo::entra('Supervisión y dirección', 'Centro');

    $this->getJson('/api/v1/ordenes/personas-que-desarman')->assertOk()->assertJsonFragment(['uuid' => $elegido->uuid, 'nombre' => $elegido->name]);
    ($this->reasignar)($elegido->uuid)->assertOk()
        ->assertJsonPath('data.estado', 'pedida')->assertJsonPath('data.dirigida_a.uuid', $elegido->uuid);

    expect(Mundo::recibieron('orden_dirigida'))->toBe([$elegido->id])
        ->and(OrdenHistorial::query()->where('orden_id', $this->orden->id)->latest('id')->value('motivo'))->toBe('Reasignada a otra persona');

    Mundo::entra('Predio', 'La Loma');
    $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk()->assertJsonCount(0, 'data.ordenes');
    Mundo::como($elegido, 'Parque Industrial');
    $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk()->assertJsonPath('data.ordenes.0.uuid', $this->orden->uuid);
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/tomar")->assertOk();
});

it('reasignar la que alguien tomó se la saca: vuelve a pedida a nombre de la otra persona', function (): void {
    $trabada = Mundo::tomada($this->orden);
    $elegido = usuarioConRolInicial('Predio');
    Mundo::entra('Supervisión y dirección', 'Centro');

    ($this->reasignar)($elegido->uuid)->assertOk()
        ->assertJsonPath('data.estado', 'pedida')->assertJsonPath('data.asignada_a', null)->assertJsonPath('data.en_desarme_at', null);

    Mundo::como($trabada, 'La Loma');
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/lista")->assertNotFound();
    Mundo::como($elegido, 'La Loma');
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/tomar")->assertOk()->assertJsonPath('data.asignada_a.uuid', $elegido->uuid);
});

it('devolverla al equipo la deja para cualquiera de la ubicación', function (): void {
    $elegido = usuarioConRolInicial('Predio');
    Mundo::entra('Supervisión y dirección', 'Centro');
    ($this->reasignar)($elegido->uuid)->assertOk();

    ($this->reasignar)(null)->assertOk()->assertJsonPath('data.dirigida_a', null);

    Mundo::entra('Predio', 'La Loma');
    $this->getJson('/api/v1/ordenes/trabajo-del-dia')->assertOk()->assertJsonPath('data.ordenes.0.uuid', $this->orden->uuid);
});

it('reasignarla dos veces a la misma persona no repite el aviso ni la historia', function (): void {
    $elegido = usuarioConRolInicial('Predio');
    Mundo::entra('Supervisión y dirección', 'Centro');

    ($this->reasignar)($elegido->uuid)->assertOk();
    $renglones = OrdenHistorial::query()->where('orden_id', $this->orden->id)->count();
    ($this->reasignar)($elegido->uuid)->assertOk();

    expect(OrdenHistorial::query()->where('orden_id', $this->orden->id)->count())->toBe($renglones)
        ->and(Mundo::recibieron('orden_dirigida'))->toBe([$elegido->id]);
});

it('no se reasigna a quien no toma órdenes, ni una orden cerrada, ni sin decir a quién', function (): void {
    Mundo::entra('Supervisión y dirección', 'Centro');

    ($this->reasignar)($this->vendedor->uuid)->assertUnprocessable()->assertJsonPath('errors.regla', 'persona_no_desarma');
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/reasignar", [])->assertUnprocessable()->assertJsonValidationErrors('persona_uuid');

    Mundo::tomada($this->orden);
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/lista")->assertOk();
    Mundo::entra('Supervisión y dirección', 'Centro');
    ($this->reasignar)(usuarioConRolInicial('Predio')->uuid)->assertUnprocessable()->assertJsonPath('errors.regla', 'orden_cerrada');
});

it('reasignar es del supervisor: ni el vendedor ni quien desarma pueden', function (string $rol, string $sucursal): void {
    $elegido = usuarioConRolInicial('Predio');
    $rol === 'Vendedor' ? Mundo::como($this->vendedor, $sucursal) : Mundo::entra($rol, $sucursal);

    ($this->reasignar)($elegido->uuid)->assertForbidden();
    $this->getJson('/api/v1/ordenes/personas-que-desarman')->assertForbidden();
    expect($this->orden->refresh()->dirigida_a)->toBeNull();
})->with([['Vendedor', 'Centro'], ['Predio', 'La Loma'], ['Buscador', 'La Loma'], ['Solo lectura', 'Centro']]);

it('quien reasigna sin ver todas las órdenes no alcanza la de otro: responde como si no existiera', function (): void {
    Mundo::como(usuarioConPermisos(['ordenes.reasignar']), 'Centro');

    ($this->reasignar)(usuarioConRolInicial('Predio')->uuid)->assertNotFound();
});

it('pasado el tiempo configurado la orden abierta figura demorada en el tablero y se puede filtrar', function (): void {
    Mundo::parametro(OrdenesParametro::DemoraMinutosAviso, 120);
    Mundo::vehiculoEn(2, 'La Loma');
    $reciente = Mundo::ordenPedida(Mundo::pieza(2), $this->vendedor);
    Mundo::como($this->vendedor, 'Centro');

    $this->travelTo(CarbonImmutable::now()->addMinutes(119));
    $this->getJson("/api/v1/ordenes/{$this->orden->uuid}")->assertOk()->assertJsonPath('data.demorada', false);
    $this->getJson('/api/v1/ordenes?demoradas=1')->assertOk()->assertJsonCount(0, 'data');

    $this->travelTo(CarbonImmutable::now()->addMinutes(2));
    $reciente->forceFill(['pedida_at' => CarbonImmutable::now()->subMinutes(5)])->save();
    $this->getJson("/api/v1/ordenes/{$this->orden->uuid}")->assertOk()->assertJsonPath('data.demorada', true);
    $this->getJson('/api/v1/ordenes?demoradas=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $this->orden->uuid);
});

it('la orden que lleva demasiado tiempo esperando le avisa una sola vez al vendedor que la pidió', function (): void {
    Mundo::parametro(OrdenesParametro::DemoraMinutosAviso, 120);

    $this->artisan('ordenes:avisar-demoras')->expectsOutput('Órdenes demoradas avisadas: 0.')->assertSuccessful();
    expect(Mundo::recibieron('orden_demorada'))->toBe([]);

    $this->travelTo(CarbonImmutable::now()->addMinutes(121));
    $this->artisan('ordenes:avisar-demoras')->expectsOutput('Órdenes demoradas avisadas: 1.')->assertSuccessful();
    $this->travelTo(CarbonImmutable::now()->addMinutes(30));
    $this->artisan('ordenes:avisar-demoras')->expectsOutput('Órdenes demoradas avisadas: 0.')->assertSuccessful();

    expect(Mundo::recibieron('orden_demorada'))->toBe([$this->vendedor->id])
        ->and($this->orden->refresh()->demora_avisada_at)->not->toBeNull();
});

it('la orden que ya está lista o rechazada no avisa por demora, y sin tiempo configurado no avisa ninguna', function (): void {
    Mundo::parametro(OrdenesParametro::DemoraMinutosAviso, 120);
    Mundo::tomada($this->orden);
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/lista")->assertOk();
    Mundo::vehiculoEn(2, 'La Loma');
    $abierta = Mundo::ordenPedida(Mundo::pieza(2), $this->vendedor);

    Mundo::parametro(OrdenesParametro::DemoraMinutosAviso, null);
    $this->travelTo(CarbonImmutable::now()->addDays(2));
    $this->artisan('ordenes:avisar-demoras')->expectsOutput('Órdenes demoradas avisadas: 0.')->assertSuccessful();

    Mundo::parametro(OrdenesParametro::DemoraMinutosAviso, 120);
    $this->artisan('ordenes:avisar-demoras')->expectsOutput('Órdenes demoradas avisadas: 1.')->assertSuccessful();
    expect($this->orden->refresh()->estado)->toBe(EstadoOrden::Lista)
        ->and($this->orden->demora_avisada_at)->toBeNull()
        ->and($abierta->refresh()->demora_avisada_at)->not->toBeNull();
});

it('el aviso por demora corre solo cada diez minutos', function (): void {
    $evento = collect(app(Illuminate\Console\Scheduling\Schedule::class)->events())
        ->first(fn ($e): bool => str_contains((string) $e->command, 'ordenes:avisar-demoras'));

    expect($evento)->not->toBeNull()->and($evento->expression)->toBe('*/10 * * * *');
});
