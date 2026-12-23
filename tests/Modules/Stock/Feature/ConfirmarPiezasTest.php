<?php

declare(strict_types=1);

use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use Tests\Modules\Stock\Support\Piezas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->capot = Piezas::nueva();
    $this->puerta = Piezas::nueva();
    $this->url = '/api/v1/stock/vehiculos/'.casoConId(1)->uuid;
});

it('muestra qué vehículos tienen piezas sugeridas, dónde están y cuáles son', function (string $rol): void {
    ubicarVehiculo(1, sectorDePrueba());
    Piezas::nueva(casoId: 2, rp: 900002, confirmacion: ConfirmacionPieza::Confirmada);
    actingAsRolInicial($rol);

    $this->getJson('/api/v1/stock/piezas-sugeridas')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rp', 99001)
        ->assertJsonPath('data.0.sugeridas', 2)
        ->assertJsonPath('data.0.ubicacion', 'La Loma · A-1');
    $this->getJson("{$this->url}/piezas-sugeridas")->assertOk()->assertJsonCount(2, 'data.piezas')
        ->assertJsonPath('data.vehiculo.rp', 99001)->assertJsonPath('data.vehiculo.ubicacion', 'La Loma · A-1')->assertJsonPath('data.vehiculo.fotos', []);
})->with(['Buscador', 'Predio', 'Depósito y logística', 'Solo lectura']);

it('una tanda confirma y descarta, con el estado, quién y cuándo; reenviarla no cambia nada', function (): void {
    $persona = actingAsRolInicial('Buscador');
    $tanda = ['piezas' => [
        ['uuid' => $this->capot->uuid, 'resultado' => 'confirmada', 'estado_conservacion' => 'bueno'],
        ['uuid' => $this->puerta->uuid, 'resultado' => 'descartada', 'observacion' => 'No está en el vehículo'],
    ]];

    $this->postJson("{$this->url}/confirmaciones", $tanda)->assertOk()->assertJsonPath('data.revisadas', 2);
    $this->postJson("{$this->url}/confirmaciones", $tanda)->assertOk()->assertJsonPath('data.revisadas', 0);

    $capot = $this->capot->fresh();
    expect($capot?->confirmacion)->toBe(ConfirmacionPieza::Confirmada)
        ->and($capot?->confirmada_por)->toBe($persona->id)
        ->and($capot?->confirmada_at)->not->toBeNull()
        ->and($capot?->estado_conservacion?->value)->toBe('bueno')
        ->and($this->puerta->historial()->count())->toBe(2)
        ->and(MostradorPieza::query()->pluck('confirmacion', 'pieza_uuid')->all())->toBe([$this->capot->uuid => 'confirmada']);
});

it('lo que otra persona ya confirmó no se descarta desde una tanda, y no queda nada a medias', function (): void {
    actingAsRolInicial('Buscador');
    $this->postJson("{$this->url}/confirmaciones", ['piezas' => [['uuid' => $this->capot->uuid, 'resultado' => 'confirmada']]])->assertOk();

    $this->postJson("{$this->url}/confirmaciones", ['piezas' => [
        ['uuid' => $this->puerta->uuid, 'resultado' => 'confirmada'],
        ['uuid' => $this->capot->uuid, 'resultado' => 'descartada'],
    ]])->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_ya_revisada');
    expect($this->puerta->fresh()?->confirmacion)->toBe(ConfirmacionPieza::Sugerida);
});

it('una pieza de otro vehículo no entra en la tanda', function (): void {
    $ajena = Piezas::nueva(casoId: 2, rp: 900002);
    actingAsRolInicial('Predio');

    $this->postJson("{$this->url}/confirmaciones", ['piezas' => [['uuid' => $ajena->uuid, 'resultado' => 'confirmada']]])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_de_otro_vehiculo');
});

it('confirmar piezas pide su permiso', function (): void {
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/stock/piezas-sugeridas')->assertForbidden();
    $this->postJson("{$this->url}/confirmaciones", ['piezas' => [['uuid' => $this->capot->uuid, 'resultado' => 'confirmada']]])->assertForbidden();
    expect($this->capot->fresh()?->confirmacion)->toBe(ConfirmacionPieza::Sugerida);
});

it('la ficha dice de qué vehículo salió, dónde está y todo lo que le pasó', function (string $rol): void {
    ubicarVehiculo(1, sectorDePrueba());
    $persona = actingAsRolInicial('Buscador');
    $this->postJson("{$this->url}/confirmaciones", ['piezas' => [['uuid' => $this->capot->uuid, 'resultado' => 'confirmada']]])->assertOk();
    actingAsRolInicial($rol);

    $ficha = $this->getJson("/api/v1/stock/piezas/{$this->capot->uuid}")->assertOk()
        ->assertJsonPath('data.rp', 99001)
        ->assertJsonPath('data.ubicacion', 'La Loma · A-1')
        ->assertJsonPath('data.historia.0.que', 'confirmacion')
        ->assertJsonPath('data.historia.0.quien', $persona->name)
        ->assertJsonPath('data.historia.1.que', 'alta');
    expect($ficha->json('data'))->not->toHaveKey('precio');
})->with(['Vendedor', 'Depósito y logística']);

it('una pieza descartada conserva su ficha', function (): void {
    $descartada = Piezas::nueva(confirmacion: ConfirmacionPieza::Descartada);
    actingAsRolInicial('Vendedor');

    $this->getJson("/api/v1/stock/piezas/{$descartada->uuid}")->assertOk()->assertJsonPath('data.confirmacion', 'descartada');
});

it('la ficha no la ve quien no consulta el stock ni trabaja en el depósito', function (): void {
    actingAsRolInicial('Predio');

    $this->getJson("/api/v1/stock/piezas/{$this->capot->uuid}")->assertForbidden();
});
