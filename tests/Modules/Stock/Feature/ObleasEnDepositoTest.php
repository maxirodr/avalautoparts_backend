<?php

declare(strict_types=1);

use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Tramites\Application\Services\MovimientosDeObleas;
use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\OrigenOblea;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Shared\Obleas\NumeroOblea;
use App\Shared\Parametros\ActualizarParametro;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\Stock\Support\Piezas;
use Tests\Modules\Tramites\Support\Bajas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $ruta = ubicacion('Ruta');
    DB::table('ubicaciones_funciones')->insert(['ubicacion_id' => $ruta->id, 'funcion' => 'guarda_autopartes']);
    $this->estante = Estanteria::query()->create(['ubicacion_id' => $ruta->id, 'nombre' => 'B-1', 'tipo' => 'estanteria', 'activo' => true]);
    $this->pieza = Piezas::nueva(casoId: 21, rp: 92001);
    $tramite = Bajas::finalizada(21);
    $movimientos = app(MovimientosDeObleas::class);
    $this->oblea = $movimientos->alta(NumeroOblea::parse('AB00000021'), TipoOblea::Definitiva, OrigenOblea::EmitidaPorBaja, ObleaEstado::Emitida, null, $tramite->id);
    $movimientos->asignar($this->oblea, $this->pieza->id, $tramite->id, 21, null);
    actingAsRolInicial('Depósito y logística');
    $this->postJson("/api/v1/stock/deposito/{$ruta->uuid}/recepciones", ['piezas' => [$this->pieza->uuid]])->assertOk();
    $this->ubicar = fn (Pieza $p) => $this->postJson("/api/v1/stock/piezas/{$p->uuid}/ubicacion", ['estanteria' => $this->estante->uuid]);
});

it('con la oblea perdida la pieza queda solo para venta directa, sale de la estantería y no vuelve', function (): void {
    ($this->ubicar)($this->pieza)->assertOk();

    $this->postJson("/api/v1/stock/piezas/{$this->pieza->uuid}/oblea/perdida", ['motivo' => 'Se despegó y se rompió'])->assertOk();

    expect($this->pieza->refresh())->solo_venta_directa->toBeTrue()->situacion->toBe(SituacionPieza::Desarmada)->estanteria_id->toBeNull()
        ->and($this->oblea->refresh())->pieza_id->toBe($this->pieza->id)->perdida_at->not->toBeNull();
    ($this->ubicar)($this->pieza)->assertUnprocessable()->assertJsonPath('errors.regla', 'oblea_perdida_no_va_a_estanteria');
    $this->postJson("/api/v1/stock/piezas/{$this->pieza->uuid}/oblea", ['codigo' => 'AB00000021', 'uuid' => (string) Str::uuid7()])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'oblea_perdida');
});

it('si el cliente lo habilita, la pieza con la oblea perdida puede ir a estantería', function (): void {
    app(ActualizarParametro::class)->execute('stock.oblea_perdida.permite_estanteria', true, 'Prueba', actorDePrueba());
    $this->postJson("/api/v1/stock/piezas/{$this->pieza->uuid}/oblea/perdida", ['motivo' => 'Se perdió en el traslado'])->assertOk();

    ($this->ubicar)($this->pieza)->assertOk();
});

it('la oblea pegada en otra pieza se corrige en la pieza y queda anotado, sin moverla de su pieza', function (): void {
    $this->postJson("/api/v1/stock/piezas/{$this->pieza->uuid}/oblea/correccion", ['motivo' => 'Se rotuló de nuevo'])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'oblea_sin_pegar');
    $this->postJson("/api/v1/stock/piezas/{$this->pieza->uuid}/oblea", ['codigo' => 'AB00000021', 'uuid' => (string) Str::uuid7()])->assertOk();

    $this->postJson("/api/v1/stock/piezas/{$this->pieza->uuid}/oblea/correccion", ['motivo' => 'Se rotuló de nuevo'])->assertOk();

    expect(PiezaHistorial::query()->where(['pieza_id' => $this->pieza->id, 'hacia' => 'corregida'])->value('motivo'))->toContain('Se rotuló de nuevo')
        ->and(Oblea::query()->where('numero', 'AB00000021')->value('pieza_id'))->toBe($this->pieza->id);
});

it('pide el motivo de la oblea perdida', function (): void {
    $this->postJson("/api/v1/stock/piezas/{$this->pieza->uuid}/oblea/perdida", [])->assertUnprocessable()->assertJsonValidationErrors('motivo');
});

it('no hay ninguna ruta del stock que pase una oblea a otra pieza', function (): void {
    $rutas = collect(app('router')->getRoutes()->getRoutes())->map(fn ($r): string => $r->uri())
        ->filter(fn (string $uri): bool => str_starts_with($uri, 'api/v1/stock/') && preg_match('/reasign|transfer|cambiar-oblea/', $uri) === 1);

    expect($rutas->all())->toBe([]);
});
