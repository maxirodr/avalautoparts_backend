<?php

declare(strict_types=1);

use App\Modules\Predio\Contracts\UbicacionDeEstructuras;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Stock\Domain\Enums\TipoEstructura;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\Stock\Support\Partidos;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->sector = sectorDePrueba(letra: 'B', numero: 2, tope: 2);
});

it('a quien pregunta dónde está un vehículo partido se le contesta con la cabina, y si no tiene, con el chasis', function (): void {
    Partidos::vehiculo(1, 'camioneta', $this->sector);
    Partidos::vehiculo(2, 'auto', sectorDePrueba(letra: 'B', numero: 3));
    Partidos::partir(1);
    Partidos::partir(2);
    $otro = sectorDePrueba(letra: 'E', numero: 1);
    $estructuras = app(UbicacionDeEstructuras::class);
    $estructuras->ubicarEnSector(1, Partidos::parte(1, TipoEstructura::Cabina)->id, 'cabina', $otro->uuid, null);
    $lugar = Partidos::lugarDelDeposito('Ruta');
    $estructuras->guardarEnDeposito(2, Partidos::parte(2, TipoEstructura::Chasis)->id, 'chasis', $lugar->ubicacion_id, $lugar->id, null);

    $donde = app(UbicacionDeVehiculos::class)->actuales([1, 2]);
    expect($donde[1]->etiqueta)->toBe('La Loma · E-1')->and($donde[1]->parte)->toBe('cabina')
        ->and($donde[2]->ubicacionNombre)->toBe('Ruta')->and($donde[2]->parte)->toBe('chasis')->and($donde[2]->estanteriaId)->toBe($lugar->id);
});

it('cada parte ocupa un lugar del sector: cuenta para el tope y se ve en la lista del sector con cuál es', function (): void {
    Partidos::vehiculo(3, 'camioneta', $this->sector);
    Partidos::partir(3);
    actingAsWithPermissions(['predio.planificar']);

    $this->getJson("/api/v1/predio/sectores/{$this->sector->uuid}/vehiculos")->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.parte', 'chasis')->assertJsonPath('data.1.parte', 'cabina')->assertJsonPath('data.1.rp', 900003);
    expect(reglaViolada(fn () => ubicarVehiculo(4, $this->sector)))->toBe('sector_lleno');
});

it('el vehículo partido ya no se ubica entero: cada parte se ubica por separado', function (): void {
    $caso = Partidos::vehiculo(5, 'auto', $this->sector);
    Partidos::partir(5);
    actingAsRolInicial('Depósito y logística');

    $this->postJson("/api/v1/predio/vehiculos/{$caso->uuid}/ubicacion", ['uuid' => (string) Str::uuid7(), 'sector_uuid' => sectorDePrueba(letra: 'B', numero: 4)->uuid])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_partido');
    expect(UbicacionVehiculo::query()->where('caso_id', 5)->whereNull('retirado_at')->whereNull('estructura_id')->exists())->toBeFalse();
});

it('la base no deja una ubicación de parte sin decir cuál es, ni dos vigentes para la misma parte', function (): void {
    Partidos::vehiculo(6, 'auto', $this->sector);
    Partidos::partir(6);
    $vigente = UbicacionVehiculo::query()->where('caso_id', 6)->whereNull('retirado_at')->sole();
    $copia = ['uuid' => (string) Str::uuid7(), 'caso_id' => 6, 'estructura_id' => $vigente->estructura_id, 'parte' => 'chasis', 'situacion' => 'en_predio',
        'ubicacion_id' => $vigente->ubicacion_id, 'sector_id' => $vigente->sector_id, 'motivo' => 'cambio', 'desde_at' => now(), 'created_at' => now(), 'updated_at' => now()];

    expect(fn () => DB::table('ubicaciones_vehiculo')->insert($copia))->toThrow(QueryException::class)
        ->and(fn () => DB::table('ubicaciones_vehiculo')->where('id', $vigente->id)->update(['parte' => null]))->toThrow(QueryException::class);
});
