<?php

declare(strict_types=1);

use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\OrdenHistorial;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Calendario\Feriado;
use App\Shared\Parametros\Parametros;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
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
    // La demora cuenta tiempo de trabajo (DH-40): los tests fijan cuándo se pidió y qué hora es, en hora de Argentina.
    $this->momento = fn (string $cuando): CarbonImmutable => CarbonImmutable::parse($cuando, CalendarioHabil::ZONA_HORARIA)->setTimezone((string) config('app.timezone'));
    $this->pedidaEl = fn (OrdenDesarme $orden, string $cuando) => $orden->forceFill(['pedida_at' => ($this->momento)($cuando)])->save();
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

it('pasado el tiempo de trabajo configurado la orden abierta figura demorada en el tablero y se puede filtrar', function (): void {
    Mundo::vehiculoEn(2, 'La Loma');
    $reciente = Mundo::ordenPedida(Mundo::pieza(2), $this->vendedor);
    ($this->pedidaEl)($this->orden, '2027-03-01 16:30');
    ($this->pedidaEl)($reciente, '2027-03-02 09:25');
    Mundo::como($this->vendedor, 'Centro');

    // Pasó toda la noche, pero de trabajo van 119 minutos: una hora del lunes y 59 minutos del martes.
    $this->travelTo(($this->momento)('2027-03-02 09:29'));
    $this->getJson("/api/v1/ordenes/{$this->orden->uuid}")->assertOk()->assertJsonPath('data.demorada', false)
        ->assertJsonPath('data.pedida_at', ($this->momento)('2027-03-01 16:30')->toIso8601String());
    $this->getJson('/api/v1/ordenes?demoradas=1')->assertOk()->assertJsonCount(0, 'data');

    $this->travelTo(($this->momento)('2027-03-02 09:30'));
    $this->getJson("/api/v1/ordenes/{$this->orden->uuid}")->assertOk()->assertJsonPath('data.demorada', true);
    $this->getJson('/api/v1/ordenes?demoradas=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $this->orden->uuid);
});

it('la orden que lleva demasiado tiempo de trabajo esperando le avisa una sola vez al vendedor que la pidió', function (): void {
    ($this->pedidaEl)($this->orden, '2027-03-01 10:00');

    $this->travelTo(($this->momento)('2027-03-01 11:50'));
    $this->artisan('ordenes:avisar-demoras')->expectsOutput('Órdenes demoradas avisadas: 0.')->assertSuccessful();
    expect(Mundo::recibieron('orden_demorada'))->toBe([]);

    $this->travelTo(($this->momento)('2027-03-01 12:01'));
    $this->artisan('ordenes:avisar-demoras')->expectsOutput('Órdenes demoradas avisadas: 1.')->assertSuccessful();
    $this->travelTo(($this->momento)('2027-03-01 12:31'));
    $this->artisan('ordenes:avisar-demoras')->expectsOutput('Órdenes demoradas avisadas: 0.')->assertSuccessful();

    expect(Mundo::recibieron('orden_demorada'))->toBe([$this->vendedor->id])
        ->and($this->orden->refresh()->demora_avisada_at)->not->toBeNull();
});

it('la orden pedida el viernes a última hora no avisa en el fin de semana ni en el feriado: avisa cuando se volvió a trabajar', function (): void {
    ($this->pedidaEl)($this->orden, '2027-03-05 17:00');
    Feriado::query()->create(['fecha' => '2027-03-08', 'descripcion' => 'Feriado de prueba']);

    foreach (['2027-03-06 12:00', '2027-03-07 20:00', '2027-03-08 16:00', '2027-03-09 09:50'] as $cuando) {
        $this->travelTo(($this->momento)($cuando));
        $this->artisan('ordenes:avisar-demoras')->expectsOutput('Órdenes demoradas avisadas: 0.')->assertSuccessful();
    }

    $this->travelTo(($this->momento)('2027-03-09 10:00'));
    $this->artisan('ordenes:avisar-demoras')->expectsOutput('Órdenes demoradas avisadas: 1.')->assertSuccessful();
    expect(Mundo::recibieron('orden_demorada'))->toBe([$this->vendedor->id]);
});

it('la franja de trabajo la cambia el cliente; si queda mal cargada o sin cargar se usa la de arranque', function (array $franja, bool $demorada): void {
    ($this->pedidaEl)($this->orden, '2027-03-01 17:00');
    Mundo::parametro(OrdenesParametro::DemoraHorarioDesde, $franja[0]);
    Mundo::parametro(OrdenesParametro::DemoraHorarioHasta, $franja[1]);
    Mundo::como($this->vendedor, 'Centro');

    $this->travelTo(($this->momento)('2027-03-02 09:00'));
    $this->getJson("/api/v1/ordenes/{$this->orden->uuid}")->assertOk()->assertJsonPath('data.demorada', $demorada);
})->with([
    'la de arranque (8:30 a 17:30): 60 minutos' => [['08:30', '17:30'], false],
    'trabajan hasta las 20: 180 minutos' => [['08:30', '20:00'], true],
    'cierra antes de abrir: vale la de arranque' => [['20:00', '08:00'], false],
    'sin cargar: vale la de arranque' => [[null, null], false],
]);

it('los parámetros de la demora arrancan con 120 minutos en la franja de 8:30 a 17:30 y se editan como los demás', function (): void {
    expect(DB::table('parametros')->whereIn('clave', ['ordenes.demora.minutos_aviso', 'ordenes.demora.horario_desde', 'ordenes.demora.horario_hasta'])->orderBy('clave')->pluck('tipo', 'clave')->all())
        ->toBe(['ordenes.demora.horario_desde' => 'hora', 'ordenes.demora.horario_hasta' => 'hora', 'ordenes.demora.minutos_aviso' => 'entero'])
        ->and(app(Parametros::class)->hora(OrdenesParametro::DemoraHorarioDesde))->toBe('08:30')
        ->and(app(Parametros::class)->hora(OrdenesParametro::DemoraHorarioHasta))->toBe('17:30')
        ->and(app(Parametros::class)->entero(OrdenesParametro::DemoraMinutosAviso))->toBe(120);

    $this->actingAs(usuarioConPermisos(['parametros.editar']));
    $this->putJson('/api/v1/parametros/ordenes.demora.horario_hasta', ['valor' => '19:00', 'motivo' => 'Trabajan hasta más tarde'])->assertOk()->assertJsonPath('data.valor', '19:00');
    $this->putJson('/api/v1/parametros/ordenes.demora.horario_desde', ['valor' => 'temprano'])->assertUnprocessable()->assertJsonPath('errors.regla', 'valor_invalido');
    expect(app(Parametros::class)->hora(OrdenesParametro::DemoraHorarioHasta))->toBe('19:00')
        ->and(app(Parametros::class)->hora(OrdenesParametro::DemoraHorarioDesde))->toBe('08:30');
});

it('la orden que ya está lista o rechazada no avisa por demora, y sin tiempo configurado no avisa ninguna', function (): void {
    Mundo::tomada($this->orden);
    $this->postJson("/api/v1/ordenes/{$this->orden->uuid}/lista")->assertOk();
    Mundo::vehiculoEn(2, 'La Loma');
    $abierta = Mundo::ordenPedida(Mundo::pieza(2), $this->vendedor);
    ($this->pedidaEl)($this->orden, '2027-03-01 09:00');
    ($this->pedidaEl)($abierta, '2027-03-01 09:00');

    Mundo::parametro(OrdenesParametro::DemoraMinutosAviso, null);
    $this->travelTo(($this->momento)('2027-03-03 12:00'));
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
