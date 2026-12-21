<?php

declare(strict_types=1);

use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Application\Services\MovimientosDeObleas;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\OrigenOblea;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Shared\Obleas\NumeroOblea;
use Illuminate\Database\QueryException;
use Tests\Modules\Stock\Support\Piezas;
use Tests\Modules\Tramites\Support\Bajas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->catalogo = PiezaCatalogo::factory()->create();
    $this->tramite = Bajas::armando(1);
    $this->movimientos = app(MovimientosDeObleas::class);
    $this->oblea = fn (string $numero, ObleaEstado $estado = ObleaEstado::Emitida): Oblea => $this->movimientos->alta(
        NumeroOblea::parse($numero), TipoOblea::Definitiva, OrigenOblea::EmitidaPorBaja, $estado, null, $this->tramite->id,
    );
    $this->pieza = fn (): Pieza => Piezas::nueva(casoId: 1, rp: 900001, catalogoId: $this->catalogo->id);
    $this->asignar = fn (Oblea $o, Pieza $p) => $this->movimientos->asignar($o, $p->id, $this->tramite->id, 1, null);
});

it('la misma oblea con y sin ceros no entra dos veces', function (): void {
    ($this->oblea)('0000012345');

    expect(reglaViolada(fn () => ($this->oblea)('00012345')))->toBe('oblea_ya_existe')
        ->and(fn () => Oblea::query()->insert([
            'uuid' => fake()->uuid(), 'numero' => '00012345', 'numero_leido' => '00012345', 'formato' => 'historica', 'tipo' => 'historica',
            'origen' => 'migracion', 'estado' => 'disponible', 'created_at' => now(), 'updated_at' => now(),
        ]))->toThrow(QueryException::class, 'uk_obleas_identidad');
});

it('una oblea asignada no pasa nunca a otra pieza: lo impiden el código y la base', function (): void {
    [$oblea, $una, $otra] = [($this->oblea)('AB00000001'), ($this->pieza)(), ($this->pieza)()];
    ($this->asignar)($oblea, $una);

    expect(reglaViolada(fn () => ($this->asignar)($oblea, $otra)))->toBe('oblea_no_disponible')
        ->and(fn () => Oblea::query()->whereKey($oblea->id)->update(['pieza_id' => $otra->id]))->toThrow(QueryException::class, 'nunca pasa a otra pieza')
        ->and(fn () => Oblea::query()->whereKey($oblea->id)->update(['pieza_id' => null, 'estado' => 'disponible']))->toThrow(QueryException::class)
        ->and(fn () => Oblea::query()->whereKey($oblea->id)->update(['numero' => 'AB00000009']))->toThrow(QueryException::class, 'no se cambia nunca')
        ->and(fn () => Oblea::query()->whereKey($oblea->id)->delete())->toThrow(QueryException::class, 'no se borra')
        ->and($oblea->refresh()->pieza_id)->toBe($una->id);
});

it('una pieza tiene una sola oblea vigente', function (): void {
    $pieza = ($this->pieza)();
    ($this->asignar)(($this->oblea)('AB00000001'), $pieza);
    $segunda = ($this->oblea)('AB00000002');

    expect(reglaViolada(fn () => ($this->asignar)($segunda, $pieza)))->toBe('pieza_ya_tiene_oblea')
        ->and(fn () => Oblea::query()->whereKey($segunda->id)->update(['pieza_id' => $pieza->id, 'estado' => 'asignada']))->toThrow(QueryException::class, 'uk_obleas_pieza_vigente');
});

it('repetir la misma asignación no hace nada', function (): void {
    [$oblea, $pieza] = [($this->oblea)('AB00000001'), ($this->pieza)()];
    ($this->asignar)($oblea, $pieza);
    ($this->asignar)($oblea, $pieza);

    expect($oblea->historial()->pluck('estado_hacia')->all())->toBe([ObleaEstado::Emitida, ObleaEstado::Asignada]);
});

it('si otra persona la tomó recién, la segunda no la pisa', function (): void {
    $oblea = ($this->oblea)('AB00000001');
    $vieja = Oblea::query()->findOrFail($oblea->id);
    [$una, $otra] = [($this->pieza)(), ($this->pieza)()];
    ($this->asignar)($oblea, $una);

    expect(reglaViolada(fn () => ($this->asignar)($vieja, $otra)))->toBe('oblea_no_disponible')
        ->and($oblea->refresh()->pieza_id)->toBe($una->id);
});

it('una oblea dada de baja no se asigna', function (): void {
    expect(reglaViolada(fn () => ($this->asignar)(($this->oblea)('AB00000001', ObleaEstado::DadaDeBaja), ($this->pieza)())))->toBe('oblea_no_disponible');
});

it('la búsqueda del mostrador encuentra la pieza por su oblea, escrita de cualquier manera', function (string $busqueda): void {
    $pieza = ($this->pieza)();
    ($this->pieza)();
    ($this->asignar)(($this->oblea)('0000012345'), $pieza);
    expect(app(ObleasDePiezas::class)->numeros([$pieza->id]))->toBe([$pieza->id => '0000012345']);

    actingAsRolInicial('Vendedor');
    $this->getJson('/api/v1/stock/mostrador?'.http_build_query(['oblea' => $busqueda]))->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $pieza->uuid)->assertJsonPath('data.0.oblea', '0000012345');
})->with(['0000012345', '00012345', '12345', '(Rudac 0000012345)']);

it('al finalizar el trámite se habilitan solas las piezas que autorizó el ente, y las demás siguen pendientes', function (): void {
    Bajas::enviada(2);
    $autorizada = Piezas::nueva(casoId: 2, rp: 900002, catalogoId: $this->catalogo->id);
    $autorizada->forceFill(['habilitacion' => HabilitacionPieza::Autorizada])->save();
    $sinAutorizar = Piezas::nueva(casoId: 2, rp: 900002, catalogoId: $this->catalogo->id);
    $deOtro = ($this->pieza)();

    actingAsRolInicial('Administración');
    $uuid = App\Modules\Tramites\Domain\Models\Tramite::query()->where('caso_id', 2)->sole()->uuid;
    $this->postJson("/api/v1/tramites/{$uuid}/finalizar")->assertOk();

    expect($autorizada->refresh()->habilitacion)->toBe(HabilitacionPieza::Habilitada)
        ->and($sinAutorizar->refresh()->habilitacion)->toBe(HabilitacionPieza::Pendiente)
        ->and($deOtro->refresh()->habilitacion)->toBe(HabilitacionPieza::Pendiente);

    actingAsRolInicial('Vendedor');
    $pendientes = collect($this->getJson('/api/v1/stock/mostrador?rp=900002')->assertOk()->json('data'))->pluck('pendiente_de_habilitacion', 'uuid');
    expect($pendientes[$autorizada->uuid])->toBeFalse()->and($pendientes[$sinAutorizar->uuid])->toBeTrue();
});
