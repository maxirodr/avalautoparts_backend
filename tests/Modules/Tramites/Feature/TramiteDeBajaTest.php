<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Tramites\Contracts\TramiteDeCaso;
use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramitePieza;
use App\Modules\Tramites\Events\TramiteEnviado;
use App\Modules\Tramites\Events\TramiteFinalizado;
use App\Modules\Tramites\Events\TramiteRechazado;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Event;
use Tests\Modules\Tramites\Support\Bajas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->capot = PiezaCatalogo::factory()->create(['descripcion' => 'CAPOT DE PRUEBA']);
    $this->motor = PiezaCatalogo::factory()->create(['descripcion' => 'MOTOR DE PRUEBA', 'tiene_numero_grabado' => true]);
    $this->accion = fn (Tramite $t, string $accion, array $datos = []) => $this->postJson("/api/v1/tramites/{$t->uuid}/{$accion}", $datos);
    $this->guardarLista = fn (Tramite $t, array $piezas) => $this->putJson("/api/v1/tramites/{$t->uuid}/piezas", ['piezas' => $piezas]);
});

it('al dar de alta un 04D o un IPV nace su trámite, en rojo y con las piezas recuperables que se pidieron', function (TipoCaso $tipo, CircuitoBaja $circuito): void {
    rpDesdeElRangoDePrueba();
    $caso = app(App\Modules\Casos\Application\Actions\RegisterCasoAction::class)->execute(
        fichaDePrueba($tipo, piezas: [new PiezaPedidaData($this->capot->uuid, true), new PiezaPedidaData($this->motor->uuid, false)]),
        actorDePrueba(),
    );

    $tramite = Tramite::query()->where('caso_id', $caso->id)->sole();
    expect($tramite->circuito)->toBe($circuito)
        ->and($tramite->estado)->toBe(TramiteEstado::Armando)
        ->and($tramite->semaforo->value)->toBe('rojo')
        ->and($tramite->piezas->pluck('pieza_catalogo_id')->all())->toBe([$this->capot->id])
        ->and($tramite->historial()->count())->toBe(1);
})->with([[TipoCaso::Baja04d, CircuitoBaja::Fisica04d], [TipoCaso::Ipv, CircuitoBaja::DigitalIpv]]);

it('04C, 04CAM y 08 no llevan trámite de piezas ante el ente', function (TipoCaso $tipo): void {
    rpDesdeElRangoDePrueba();
    casoDePrueba($tipo);

    expect(Tramite::query()->count())->toBe(0);
})->with([TipoCaso::Baja04c, TipoCaso::Baja04cam, TipoCaso::Formulario08]);

it('no se envía hasta que la documentación física está en Bahía Blanca', function (): void {
    $tramite = Bajas::armando(piezas: [$this->capot]);
    actingAsRolInicial('Administración');

    ($this->accion)($tramite, 'enviar')->assertUnprocessable()->assertJsonPath('errors.regla', 'falta_documentacion_en_bahia');

    ($this->accion)($tramite, 'documentacion-en-bahia')->assertOk();
    ($this->accion)($tramite, 'enviar')->assertOk()->assertJsonPath('data.semaforo', 'blanco');
});

it('recorre rojo, blanco y azul, y cada paso queda con quién y cuándo', function (): void {
    Event::fake([TramiteEnviado::class, TramiteFinalizado::class]);
    $tramite = Bajas::armando(piezas: [$this->capot]);
    $persona = actingAsRolInicial('Administración');

    ($this->accion)($tramite, 'documentacion-en-bahia')->assertOk()->assertJsonPath('data.semaforo', 'rojo');
    ($this->accion)($tramite, 'enviar')->assertOk()->assertJsonPath('data.semaforo', 'blanco');
    ($this->accion)($tramite, 'finalizar')->assertOk()
        ->assertJsonPath('data.semaforo', 'azul')
        ->assertJsonPath('data.historia.*.estado', ['armando', 'lista_congelada', 'enviado', 'finalizado'])
        ->assertJsonPath('data.historia.3.quien', $persona->name);
    ($this->accion)($tramite, 'finalizar')->assertOk();

    expect($tramite->refresh()->semaforo->value)->toBe('azul')->and($tramite->finalizado_por)->toBe($persona->id);
    Event::assertDispatchedTimes(TramiteEnviado::class, 1);
    Event::assertDispatchedTimes(TramiteFinalizado::class, 1);
});

it('no se finaliza un trámite que no se envió', function (): void {
    actingAsRolInicial('Administración');

    ($this->accion)(Bajas::armando(), 'finalizar')->assertUnprocessable()->assertJsonPath('errors.regla', 'tramite_transicion_invalida');
});

it('la fecha de aprobación se puede cargar, pero no futura', function (): void {
    $tramite = Bajas::enviada();
    actingAsRolInicial('Administración');

    ($this->accion)($tramite, 'finalizar', ['aprobado_el' => now()->addDays(2)->toDateString()])->assertJsonValidationErrorFor('aprobado_el');
    ($this->accion)($tramite, 'finalizar', ['aprobado_el' => '2026-12-01'])->assertOk();

    expect($tramite->refresh()->finalizado_at->toDateString())->toBe('2026-12-01');
});

it('al presentar la lista queda quién la armó y cuándo, y no se toca más', function (): void {
    $tramite = Bajas::armando(piezas: [$this->capot]);
    $persona = actingAsRolInicial('Administración');

    ($this->accion)($tramite, 'congelar-lista')->assertOk()
        ->assertJsonPath('data.lista.armada_por', $persona->name)
        ->assertJsonPath('data.estado', 'lista_congelada');

    ($this->guardarLista)($tramite, [])->assertUnprocessable()->assertJsonPath('errors.regla', 'lista_congelada');
    expect($tramite->piezas()->count())->toBe(1);
});

it('trae el código de inscripción del pie del formulario', function (): void {
    config(['tramites.declaracion.codigo_inscripcion' => 'X-00-00000000-0']);
    $tramite = Bajas::armando();
    actingAsRolInicial('Administración');

    $this->getJson("/api/v1/tramites/{$tramite->uuid}")->assertOk()->assertJsonPath('data.lista.codigo_inscripcion', 'X-00-00000000-0');
});

it('no deja avanzar sin el número grabado de la pieza que lo lleva', function (): void {
    $tramite = Bajas::armando(piezas: [$this->motor]);
    actingAsRolInicial('Administración');

    ($this->accion)($tramite, 'congelar-lista')->assertUnprocessable()->assertJsonPath('errors.regla', 'falta_numero_grabado');

    ($this->guardarLista)($tramite, [['pieza_uuid' => $this->motor->uuid, 'numero_grabado' => 'mot-ficticio-1']])->assertOk()
        ->assertJsonPath('data.lista.piezas.0.numero_grabado', 'MOT-FICTICIO-1');
    ($this->accion)($tramite, 'congelar-lista')->assertOk();
});

it('la base no deja congelar una pieza sin su número grabado aunque el código se equivoque', function (): void {
    $tramite = Bajas::armando(piezas: [$this->motor]);

    expect(fn () => TramitePieza::query()->where('tramite_id', $tramite->id)->update(['congelada' => true]))->toThrow(QueryException::class);
});

it('toma el número grabado de la ficha, también si se cargó después, y no pisa el tipeado', function (): void {
    $chasis = PiezaCatalogo::factory()->create(['descripcion' => 'TRAMO DE CHASIS DE PRUEBA', 'tiene_numero_grabado' => true]);
    casoConId(1, chasis: 'CHASIS-FICTICIO-1');
    $tramite = Bajas::armando(piezas: [$this->motor, $chasis]);
    $numeros = fn (): array => $tramite->piezas()->reorder('pieza_catalogo_id')->pluck('numero_grabado', 'pieza_catalogo_id')->all();
    expect($numeros())->toBe([$this->motor->id => null, $chasis->id => 'CHASIS-FICTICIO-1']);

    casoConId(1)->vehiculo()->update(['numero_motor' => 'MOTOR-FICTICIO-1']);
    actingAsRolInicial('Administración');
    ($this->guardarLista)($tramite, [['pieza_uuid' => $this->motor->uuid], ['pieza_uuid' => $chasis->uuid, 'numero_grabado' => 'TIPEADO-1']])->assertOk();
    ($this->accion)($tramite, 'congelar-lista')->assertOk();

    expect($numeros())->toBe([$this->motor->id => 'MOTOR-FICTICIO-1', $chasis->id => 'TIPEADO-1']);
});

it('propone y acepta solo piezas que se piden hoy y que le corresponden al tipo de vehículo', function (): void {
    $deCamion = PiezaCatalogo::factory()->soloCamion()->create();
    $inactiva = PiezaCatalogo::factory()->inactiva()->create();
    $tramite = Bajas::armando(tipoVehiculo: 'auto');
    actingAsRolInicial('Administración');

    $propuestas = $this->getJson("/api/v1/tramites/{$tramite->uuid}/piezas-posibles")->assertOk()->json('data.*.pieza_uuid');
    expect($propuestas)->toContain($this->capot->uuid)->not->toContain($deCamion->uuid)->not->toContain($inactiva->uuid);

    ($this->guardarLista)($tramite, [['pieza_uuid' => $deCamion->uuid]])->assertJsonPath('errors.regla', 'pieza_no_corresponde');
    ($this->guardarLista)($tramite, [['pieza_uuid' => $inactiva->uuid]])->assertJsonPath('errors.regla', 'pieza_no_se_pide');
    ($this->guardarLista)($tramite, [['pieza_uuid' => $this->capot->uuid]])->assertOk()->assertJsonCount(1, 'data.lista.piezas');
});

it('la pieza que se desactivó después sigue en la lista del trámite que ya la tenía', function (): void {
    $tramite = Bajas::armando(piezas: [$this->capot]);
    $this->capot->update(['activo' => false]);
    actingAsRolInicial('Administración');

    ($this->guardarLista)($tramite, [['pieza_uuid' => $this->capot->uuid]])->assertOk()->assertJsonCount(1, 'data.lista.piezas');
});

it('el circuito se elige caso por caso, solo antes de presentar', function (): void {
    $tramite = Bajas::armando();
    actingAsRolInicial('Administración');
    $cambiar = fn (string $circuito) => $this->putJson("/api/v1/tramites/{$tramite->uuid}/circuito", ['circuito' => $circuito]);

    $cambiar('digital_ipv')->assertOk()->assertJsonPath('data.circuito', 'digital_ipv');
    ($this->accion)($tramite, 'congelar-lista')->assertOk();
    $cambiar('fisica_04d')->assertUnprocessable()->assertJsonPath('errors.regla', 'tramite_ya_presentado');
});

it('un rechazo queda con su motivo y se rehace sobre el mismo caso con lo ya cargado', function (): void {
    Event::fake([TramiteRechazado::class]);
    $tramite = Bajas::enviada(piezas: [$this->capot]);
    actingAsRolInicial('Administración');

    ($this->accion)($tramite, 'rechazar')->assertJsonValidationErrorFor('motivo');
    ($this->accion)($tramite, 'rechazar', ['motivo' => 'Faltaba una firma'])->assertOk()
        ->assertJsonPath('data.estado', 'rechazado')->assertJsonPath('data.semaforo', 'rojo')->assertJsonPath('data.rechazo_motivo', 'Faltaba una firma');
    Event::assertDispatchedTimes(TramiteRechazado::class, 1);

    ($this->accion)($tramite, 'rehacer')->assertOk()->assertJsonPath('data.estado', 'armando')->assertJsonCount(1, 'data.lista.piezas');
    ($this->accion)($tramite, 'enviar')->assertOk()->assertJsonPath('data.semaforo', 'blanco');
});

it('el trámite de un caso anulado queda como estaba', function (): void {
    $tramite = Bajas::armando();
    casoConId(1)->forceFill(['estado' => 'anulado', 'anulado_at' => now(), 'anulado_motivo' => 'Prueba'])->save();
    actingAsRolInicial('Administración');

    ($this->accion)($tramite, 'documentacion-en-bahia')->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_anulado');
});

it('supervisión lo mira y no lo mueve; el vendedor no entra', function (): void {
    $tramite = Bajas::enviada();
    actingAsRolInicial('Supervisión y dirección');
    $this->getJson("/api/v1/tramites/{$tramite->uuid}")->assertOk();
    $this->getJson('/api/v1/tramites/casos/'.casoConId(1)->uuid)->assertOk()->assertJsonPath('data.uuid', $tramite->uuid);
    ($this->accion)($tramite, 'finalizar')->assertForbidden();

    actingAsRolInicial('Vendedor');
    $this->getJson("/api/v1/tramites/{$tramite->uuid}")->assertForbidden();
});

it('el vehículo está apto para desarmar recién con el trámite finalizado, y si no, dice por qué', function (): void {
    $aptitud = fn (int $casoId) => app(TramiteDeCaso::class)->aptitud($casoId);

    Bajas::armando(1);
    Bajas::enviada(2);
    Bajas::finalizada(3);
    casoConId(4, tipoCaso: 'baja_04c');
    casoConId(5);

    expect($aptitud(1)->motivo)->toBe('La documentación todavía no está en Bahía Blanca y el trámite de baja no se envió.')
        ->and($aptitud(2)->motivo)->toBe('El trámite de baja está en el ente, esperando la aprobación.')
        ->and($aptitud(3)->apto)->toBeTrue()
        ->and($aptitud(4)->apto)->toBeTrue()
        ->and($aptitud(5)->motivo)->toBe('El trámite de baja todavía no está cargado.');
});

it('el envío y la aprobación quedan una sola vez como movimientos del caso', function (): void {
    Bajas::finalizada(1);
    $tramite = Tramite::query()->sole();
    event(new TramiteFinalizado(1, $tramite->uuid, null));

    expect(casoConId(1)->hitos()->orderBy('id')->pluck('tipo')->map->value->all())->toBe(['envio_ente', 'aprobacion_ente']);
});
