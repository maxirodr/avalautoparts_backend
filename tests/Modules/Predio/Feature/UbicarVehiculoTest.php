<?php

declare(strict_types=1);

use App\Modules\Predio\Contracts\CargaDeUbicaciones;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Contracts\VehiculoImportado;
use App\Modules\Predio\Domain\Exceptions\LugarLlenoException;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Predio\Events\VehiculoUbicado;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

beforeEach(fn () => sembrarBase());

it('un sector lleno no se puede elegir y no queda nada a medias', function (): void {
    $sector = sectorDePrueba(tope: 1);
    ubicarVehiculo(1, $sector);

    expect(reglaViolada(fn () => ubicarVehiculo(2, $sector)))->toBe('sector_lleno')
        ->and(UbicacionVehiculo::query()->where('caso_id', 2)->exists())->toBeFalse();
});

it('una zona llena tampoco, aunque el sector tenga lugar', function (): void {
    $uno = sectorDePrueba(numero: 1, tope: 5, topeZona: 2);
    $dos = sectorDePrueba(numero: 2, tope: 5);
    ubicarVehiculo(1, $uno);
    ubicarVehiculo(2, $uno);

    expect(reglaViolada(fn () => ubicarVehiculo(3, $dos)))->toBe('zona_llena');
});

it('la ubicación provisoria no le saca lugar a la zona', function (): void {
    $descarga = sectorDePrueba(numero: null, tope: null, topeZona: 1, provisorio: true);
    $sector = sectorDePrueba(numero: 1, tope: 1);
    ubicarVehiculo(1, $descarga);
    ubicarVehiculo(2, $descarga);

    expect(ubicarVehiculo(3, $sector)->nueva)->toBeTrue()
        ->and(ubicarVehiculo(4, $descarga)->nueva)->toBeTrue();
});

it('cambiar de lugar libera el anterior y deja escrito cuándo y por qué', function (): void {
    $uno = sectorDePrueba(numero: 1, tope: 1);
    $dos = sectorDePrueba(numero: 2, tope: 1);
    ubicarVehiculo(1, $uno);
    ubicarVehiculo(1, $dos);

    $anterior = UbicacionVehiculo::query()->where('sector_id', $uno->id)->firstOrFail();
    expect($anterior->retirado_at)->not->toBeNull()
        ->and($anterior->motivo_retiro)->not->toBeNull()
        ->and(ubicarVehiculo(2, $uno)->nueva)->toBeTrue()
        ->and(app(UbicacionDeVehiculos::class)->actual(1)?->etiqueta)->toBe('La Loma · A-2');
});

it('si el lugar nuevo está lleno, el vehículo sigue donde estaba', function (): void {
    $uno = sectorDePrueba(numero: 1, tope: 1);
    $dos = sectorDePrueba(numero: 2, tope: 1);
    ubicarVehiculo(1, $uno);
    ubicarVehiculo(2, $dos);

    expect(fn () => ubicarVehiculo(1, $dos))->toThrow(LugarLlenoException::class)
        ->and(app(UbicacionDeVehiculos::class)->actual(1)?->sectorId)->toBe($uno->id);
});

it('el reenvío del celular con el mismo uuid no duplica ni avisa de nuevo, aunque el sector ya esté lleno', function (): void {
    Event::fake([VehiculoUbicado::class]);
    $sector = sectorDePrueba(tope: 1);
    $uuid = Str::uuid7()->toString();

    $primero = ubicarVehiculo(1, $sector, $uuid);
    $segundo = ubicarVehiculo(1, $sector, $uuid);

    expect($segundo->nueva)->toBeFalse()
        ->and($segundo->ubicacion->id)->toBe($primero->ubicacion->id)
        ->and(UbicacionVehiculo::query()->count())->toBe(1);
    Event::assertDispatchedTimes(VehiculoUbicado::class, 1);
});

it('la base no admite dos ubicaciones vigentes del mismo vehículo', function (): void {
    $fila = ubicarVehiculo(1, sectorDePrueba())->ubicacion;

    DB::table('ubicaciones_vehiculo')->insert([
        'uuid' => Str::uuid7()->toString(), 'caso_id' => 1, 'situacion' => 'en_predio', 'ubicacion_id' => $fila->ubicacion_id,
        'sector_id' => $fila->sector_id, 'motivo' => 'cambio', 'desde_at' => now(),
    ]);
})->throws(UniqueConstraintViolationException::class);

it('un sector desactivado no se puede elegir', function (): void {
    $sector = sectorDePrueba();
    $sector->update(['activo' => false]);

    expect(reglaViolada(fn () => ubicarVehiculo(1, $sector)))->toBe('sector_no_disponible');
});

it('la importación avisa que se pasó el tope y ubica igual', function (): void {
    $sector = sectorDePrueba(letra: 'C', numero: 3, tope: 1);
    ubicarVehiculo(1, $sector);
    casoConId(2);
    $actor = usuarioConRolInicial('Administrador')->id;

    $resultado = app(CargaDeUbicaciones::class)->ubicar(new VehiculoImportado(2, 'La Loma', 'c', 3), $actor);

    expect($resultado->aviso)->toBe('El sector C-3 quedó por encima de su tope.')
        ->and(app(UbicacionDeVehiculos::class)->actual(2)?->sectorEtiqueta)->toBe('C-3');
});

it('la importación rechaza la fila si el lugar no existe: no lo inventa', function (): void {
    sectorDePrueba(letra: 'C', numero: 3);
    $actor = usuarioConRolInicial('Administrador')->id;
    $carga = app(CargaDeUbicaciones::class);

    expect(reglaViolada(fn () => $carga->ubicar(new VehiculoImportado(2, 'La Loma', 'C', 9), $actor)))->toBe('sector_inexistente')
        ->and(reglaViolada(fn () => $carga->ubicar(new VehiculoImportado(2, 'Otro', 'C', 3), $actor)))->toBe('ubicacion_inexistente');
});
