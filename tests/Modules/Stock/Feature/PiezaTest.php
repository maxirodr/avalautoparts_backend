<?php

declare(strict_types=1);

use App\Modules\Stock\Application\Actions\RegisterPiezaAction;
use App\Modules\Stock\Application\Data\NuevaPieza;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Exceptions\PiezaInmutableException;
use App\Modules\Stock\Domain\Models\Pieza;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Stock\Support\Piezas;

beforeEach(fn () => sembrarBase());

it('una pieza sin documentación se identifica por el RP de su vehículo', function (): void {
    $pieza = Piezas::nueva(conDocumentacion: false, rp: 99001);

    expect($pieza->fresh()?->habilitacion)->toBe(HabilitacionPieza::NoAplica)
        ->and($pieza->identificacionSinOblea())->toBe('RP 99001')
        ->and(Pieza::query()->where('rp', 99001)->count())->toBe(1);
});

it('una pieza con documentación nace pendiente de habilitación', function (): void {
    expect(Piezas::nueva(conDocumentacion: true)->fresh()?->habilitacion)->toBe(HabilitacionPieza::Pendiente);
});

it('una pieza sin vehículo solo entra si es migrada con código interno', function (): void {
    $alta = app(RegisterPiezaAction::class);
    $catalogo = Piezas::catalogoId();
    $migrada = $alta->execute(new NuevaPieza(null, null, $catalogo, false, OrigenPieza::Migracion, codigoInternoLegado: '*1*'), null);

    expect($migrada->rp)->toBeNull()
        ->and($migrada->identificacionSinOblea())->toBe('Código *1*')
        ->and(reglaViolada(fn () => $alta->execute(new NuevaPieza(null, null, $catalogo, false, OrigenPieza::Migracion), null)))->toBe('pieza_sin_vehiculo')
        ->and(reglaViolada(fn () => $alta->execute(new NuevaPieza(null, null, $catalogo, false, OrigenPieza::AltaManual, codigoInternoLegado: '*1*'), null)))->toBe('pieza_sin_vehiculo');
});

it('un vehículo sin RP no puede dar piezas', function (): void {
    $alta = app(RegisterPiezaAction::class);

    expect(reglaViolada(fn () => $alta->execute(new NuevaPieza(1, null, Piezas::catalogoId(), false, OrigenPieza::Recepcion), null)))->toBe('pieza_sin_rp');
});

it('la pieza no cambia de vehículo ni de RP', function (string $campo): void {
    $pieza = Piezas::nueva();

    expect(fn () => $pieza->forceFill([$campo => 99999])->save())->toThrow(PiezaInmutableException::class);
})->with(['caso_id', 'rp']);

it('la base sostiene las reglas de la pieza aunque el código falle', function (array $cambio): void {
    $pieza = Piezas::nueva(conDocumentacion: false);

    expect(fn () => DB::table('piezas')->where('id', $pieza->id)->update($cambio))->toThrow(QueryException::class);
})->with([
    'sin vehículo y no migrada' => [['caso_id' => null, 'rp' => null]],
    'habilitación sin documentación' => [['habilitacion' => 'pendiente']],
    'en estantería sin estante' => [['situacion' => 'en_estanteria']],
]);

it('la historia guarda el alta y no se edita ni se borra', function (): void {
    $renglon = Piezas::nueva()->historial()->firstOrFail();

    expect($renglon->hacia)->toBe('sugerida')
        ->and(fn () => $renglon->forceFill(['motivo' => 'otro'])->save())->toThrow(LogicException::class)
        ->and(fn () => $renglon->delete())->toThrow(LogicException::class);
});
