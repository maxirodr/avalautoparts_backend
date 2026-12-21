<?php

declare(strict_types=1);

use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use Illuminate\Support\Str;
use Tests\Modules\Stock\Support\Piezas;
use Tests\Modules\Tramites\Support\TramiteDeCasoFalso;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    TramiteDeCasoFalso::instalar();
    $this->travelTo('2026-12-21 15:00:00');
    $this->sector = sectorDePrueba(tope: 1);
    $this->caso = casoConId(1, rp: 99001);
    Piezas::nueva();
    ubicarVehiculo(1, $this->sector);
    actingAsRolInicial('Administración');

    /** Emite el traslado y devuelve el uuid de su primer tramo. */
    $this->emitir = fn (string $origen, string $destino): string => $this->postJson("/api/v1/casos/{$this->caso->uuid}/traslados", [
        'origen' => ubicacion($origen)->uuid, 'destino' => ubicacion($destino)->uuid, 'grua_propia' => true,
    ])->assertCreated()->json('data.tramos.0.uuid');
    $this->salir = fn (string $tramo, ?string $fecha = null) => $this
        ->postJson("/api/v1/casos/tramos/{$tramo}/salida", array_filter(['fecha' => $fecha]))->assertOk();
    $this->ocupados = fn (): int => UbicacionVehiculo::query()->vigentes()->where('sector_id', $this->sector->id)->count();
});

it('el lugar se libera recién cuando el vehículo sale, no al pedir el traslado', function (): void {
    $tramo = ($this->emitir)('La Loma', 'Parque Industrial');
    expect(($this->ocupados)())->toBe(1);

    ($this->salir)($tramo);

    expect(($this->ocupados)())->toBe(0)
        ->and(UbicacionVehiculo::query()->vigentes()->where('caso_id', 1)->sole()->situacion->value)->toBe('en_transito')
        ->and(MostradorPieza::query()->sole()->etiqueta_ubicacion)->toBe('Viajando');
    // El lugar que dejó lo puede usar otro.
    ubicarVehiculo(2, $this->sector);
    expect(($this->ocupados)())->toBe(1);
});

it('al llegar a otro predio se lo vuelve a recibir y mientras tanto figura entre los esperados', function (): void {
    ($this->salir)(($this->emitir)('La Loma', 'Parque Industrial'));
    $nuevo = sectorDePrueba(letra: 'D', predio: 'Parque Industrial');
    actingAsRolInicial('Predio');

    $this->getJson('/api/v1/predio/vehiculos-esperados')->assertOk()->assertJsonPath('data.0.uuid', $this->caso->uuid);
    $this->getJson('/api/v1/predio/vehiculos?buscar=99001')->assertOk()
        ->assertJsonPath('data.0.en_predio', false)->assertJsonPath('data.0.ubicacion', 'Viajando');
    $recibir = fn () => $this->postJson('/api/v1/predio/recepciones', [
        'uuid' => Str::uuid7()->toString(), 'caso_uuid' => $this->caso->uuid, 'sector_uuid' => $nuevo->uuid,
    ]);
    $recibir()->assertCreated();
    $recibir()->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_ya_recibido');

    expect(UbicacionVehiculo::query()->vigentes()->where('caso_id', 1)->sole()->sector_id)->toBe($nuevo->id);
    $this->getJson('/api/v1/predio/vehiculos?buscar=99001')->assertOk()->assertJsonPath('data.0.en_predio', true);
    $this->getJson('/api/v1/predio/vehiculos-esperados')->assertOk()->assertJsonCount(0, 'data');
});

it('una salida vieja cargada tarde, de otro lugar o de antes de recibirlo, no lo saca de su sector', function (string $origen, ?string $fecha): void {
    ($this->salir)(($this->emitir)($origen, $origen === 'La Loma' ? 'Parque Industrial' : 'La Loma'), $fecha);

    expect(($this->ocupados)())->toBe(1);
})->with([
    'de otro lugar' => ['Parque Industrial', null],
    'de antes' => ['La Loma', '2026-12-10T10:00:00-03:00'],
]);

it('si para en un depósito de terceros, se sabe en cuál', function (): void {
    $deposito = Ubicacion::query()->create(['nombre' => 'Depósito Ficticio', 'tipo' => 'deposito_tercero', 'activo' => true, 'orden' => 90]);
    $tramo = ($this->emitir)('La Loma', 'Depósito Ficticio');
    ($this->salir)($tramo);
    $this->postJson("/api/v1/casos/tramos/{$tramo}/llegada")->assertOk();

    expect(UbicacionVehiculo::query()->vigentes()->where('caso_id', 1)->sole())
        ->situacion->value->toBe('en_deposito_tercero')
        ->ubicacion_id->toBe($deposito->id);
});
