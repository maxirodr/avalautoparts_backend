<?php

declare(strict_types=1);

use App\Modules\Tramites\Contracts\RegistroObleasMigradas;
use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\OrigenOblea;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Domain\Models\ObleaHistorial;
use App\Modules\Tramites\Events\ObleaAsignada;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\Event;
use Tests\Modules\Stock\Support\Piezas;

beforeEach(function (): void {
    sembrarBase();
    $this->registro = app(RegistroObleasMigradas::class);
    $this->una = Piezas::nueva(casoId: 1, rp: 900001)->id;
    $this->otra = Piezas::nueva(casoId: 1, rp: 900001)->id;
});

it('guarda la grafía original y el número canónico, con origen migración, asignada a la pieza', function (): void {
    Event::fake([ObleaAsignada::class]);
    app(RegistroObleasMigradas::class)->asignar($this->una, ' 0009900007 ', null);

    $oblea = Oblea::query()->sole();
    expect($oblea->numero_leido)->toBe(' 0009900007 ')
        ->and($oblea->numero)->toBe('0009900007')
        ->and($oblea->numero_sin_ceros)->toBe('9900007')
        ->and($oblea->formato)->toBe('etiqueta_04d')
        ->and($oblea->tipo)->toBe(TipoOblea::Historica)
        ->and($oblea->origen)->toBe(OrigenOblea::Migracion)
        ->and($oblea->estado)->toBe(ObleaEstado::Asignada)
        ->and($oblea->pieza_id)->toBe($this->una)
        ->and($oblea->compra_obleas_id)->toBeNull()
        ->and($oblea->tramite_id)->toBeNull()
        ->and(ObleaHistorial::query()->where('oblea_id', $oblea->id)->sole()->motivo)->toBe('Migrada del sistema anterior');
    Event::assertDispatched(ObleaAsignada::class, fn (ObleaAsignada $e): bool => $e->piezaId === $this->una && $e->casoId === null);
});

it('la oblea nueva de dos letras queda como definitiva', function (): void {
    $this->registro->asignar($this->una, 'ZZ-0990-0007', null);

    expect(Oblea::query()->sole())->tipo->toBe(TipoOblea::Definitiva)->numero->toBe('ZZ09900007')->formato->toBe('nueva');
});

it('8, 10 dígitos y sin ceros son la misma oblea', function (): void {
    $this->registro->asignar($this->una, '09900007', null);

    expect($this->registro->piezaDeLaOblea('09900007'))->toBe($this->una)
        ->and($this->registro->piezaDeLaOblea('0009900007'))->toBe($this->una)
        ->and($this->registro->piezaDeLaOblea('9900007'))->toBe($this->una);
});

it('es idempotente: la misma oblea, con otros ceros, ya de esa pieza no hace nada', function (): void {
    $this->registro->asignar($this->una, '09900007', null);
    $this->registro->asignar($this->una, '0009900007', null);

    expect(Oblea::query()->count())->toBe(1)
        ->and(Oblea::query()->sole()->numero_leido)->toBe('09900007')
        ->and(ObleaHistorial::query()->count())->toBe(1);
});

it('la misma oblea sin ceros ya de otra pieza no se carga ni se fusiona: decide el cliente', function (): void {
    $this->registro->asignar($this->una, '09900007', null);

    try {
        $this->registro->asignar($this->otra, '0009900007', null);
        $this->fail('Debió rechazar la oblea de otra pieza.');
    } catch (ReglaDeNegocioException $e) {
        expect($e->regla)->toBe('oblea_de_otra_pieza')
            ->and($e->getMessage())->not->toContain('9900007')
            ->and($e->getMessage())->not->toContain('oblea_de_otra_pieza');
    }

    expect(Oblea::query()->sole()->pieza_id)->toBe($this->una)
        ->and($this->registro->piezaDeLaOblea('9900007'))->toBe($this->una);
});

it('la pieza que ya tiene otra oblea no recibe una segunda', function (): void {
    $this->registro->asignar($this->una, '09900007', null);

    expect(reglaViolada(fn () => $this->registro->asignar($this->una, '09900008', null)))->toBe('pieza_ya_tiene_oblea')
        ->and(Oblea::query()->count())->toBe(1);
});

it('la oblea que ya está en el stock sin pieza no se carga encima', function (): void {
    Oblea::query()->insert([
        'uuid' => fake()->uuid(), 'numero' => '09900009', 'numero_leido' => '09900009', 'formato' => 'historica', 'tipo' => 'historica',
        'origen' => 'stock_propio', 'estado' => 'disponible', 'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(reglaViolada(fn () => $this->registro->asignar($this->una, '0009900009', null)))->toBe('oblea_ya_existe')
        ->and(Oblea::query()->where('numero', '09900009')->sole()->pieza_id)->toBeNull();
});

it('lo que no es un número de oblea se rechaza con un mensaje llano y sin el número', function (string $leido): void {
    try {
        $this->registro->asignar($this->una, $leido, null);
        $this->fail('Debió rechazar el número.');
    } catch (ReglaDeNegocioException $e) {
        expect($e->regla)->toBe('oblea_invalida')->and($e->getMessage())->toBe('No es un número de oblea válido.');
    }

    expect(Oblea::query()->count())->toBe(0);
})->with(['ABC', '', '000', '12345678901', 'ZZ123']);

it('buscar un número que no es oblea o que nadie tiene da null', function (): void {
    $this->registro->asignar($this->una, '09900007', null);

    expect($this->registro->piezaDeLaOblea('09900008'))->toBeNull()
        ->and($this->registro->piezaDeLaOblea(''))->toBeNull()
        ->and($this->registro->piezaDeLaOblea('000'))->toBeNull()
        ->and($this->registro->piezaDeLaOblea('¿?'))->toBeNull();
});

it('la oblea sin ceros se carga igual: completa con ceros a la histórica y conserva cómo venía', function (): void {
    $this->registro->asignar($this->una, '9900007', null);

    expect(Oblea::query()->sole())
        ->numero_leido->toBe('9900007')
        ->numero->toBe('09900007')
        ->numero_sin_ceros->toBe('9900007')
        ->formato->toBe('historica')
        ->tipo->toBe(TipoOblea::Historica)
        ->and($this->registro->piezaDeLaOblea('0009900007'))->toBe($this->una);
});

it('la oblea sin ceros de 9 cifras no entra en la histórica: completa a la etiqueta del 04D', function (): void {
    $this->registro->asignar($this->una, '199000071', null);

    expect(Oblea::query()->sole())->numero->toBe('0199000071')->formato->toBe('etiqueta_04d')->numero_leido->toBe('199000071');
});

it('la oblea sin ceros que ya es de otra pieza tampoco se carga', function (): void {
    $this->registro->asignar($this->una, '0009900007', null);

    expect(reglaViolada(fn () => $this->registro->asignar($this->otra, '9900007', null)))->toBe('oblea_de_otra_pieza')
        ->and(Oblea::query()->count())->toBe(1);
});
