<?php

declare(strict_types=1);

use App\Modules\Stock\Contracts\PiezaMigrada;
use App\Modules\Stock\Contracts\RegistroPiezasMigradas;
use App\Modules\Stock\Contracts\VentasDelSistemaViejo;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Stock\Support\Piezas;

beforeEach(function (): void {
    sembrarBase();
    $this->deposito = ubicacion('Ruta')->id;
    DB::table('ubicaciones_funciones')->insert(['ubicacion_id' => $this->deposito, 'funcion' => 'guarda_autopartes']);
    $this->ventas = app(VentasDelSistemaViejo::class);
    $this->catalogoId = Piezas::catalogoId();
    casoConId(1, 99001);
    $this->enEstante = fn (string $estanteria = 'B4'): int => app(RegistroPiezasMigradas::class)
        ->registrar(new PiezaMigrada($this->catalogoId, $this->deposito, 1, $estanteria), null);
});

/** Lo que se vendió en este sistema (Entrega 3): sin pasar por las ventas del sistema anterior. */
function vendidaEnEsteSistema(int $piezaId): void
{
    Pieza::query()->findOrFail($piezaId)->forceFill(['estado_comercial' => EstadoComercialPieza::Vendida])->save();
}

/** @return list<string|null> */
function motivosComerciales(int $piezaId): array
{
    return PiezaHistorial::query()->where('pieza_id', $piezaId)->where('maquina', MaquinaPieza::EstadoComercial)
        ->orderBy('id')->pluck('motivo')->all();
}

it('ofrece como candidatas las piezas de ese RP y esa pieza que siguen en el stock y no están vendidas', function (): void {
    $enEstante = ($this->enEstante)();
    $sugerida = Piezas::nueva(casoId: 1, rp: 99001, catalogoId: $this->catalogoId)->id;
    $descartada = Piezas::nueva(casoId: 1, rp: 99001, confirmacion: ConfirmacionPieza::Descartada, catalogoId: $this->catalogoId)->id;
    $vendida = ($this->enEstante)();
    vendidaEnEsteSistema($vendida);
    Piezas::nueva(casoId: 1, rp: 99001);
    casoConId(2, 99002);
    Piezas::nueva(casoId: 2, rp: 99002, catalogoId: $this->catalogoId);

    $candidatas = $this->ventas->candidatas(99001, $this->catalogoId);

    expect(array_map(fn ($p): int => $p->id, $candidatas))->toBe([$enEstante, $sugerida])
        ->and($candidatas[0]->estanteria)->toBe('B4')
        ->and($candidatas[0]->rp)->toBe(99001)
        ->and($candidatas[0]->estadoComercial)->toBe('disponible')
        ->and($candidatas[1]->estanteria)->toBeNull()
        ->and(in_array($descartada, array_map(fn ($p): int => $p->id, $candidatas), true))->toBeFalse();
});

it('lo vendido por el sistema anterior se descuenta del stock y queda en su historia', function (): void {
    $pieza = ($this->enEstante)();

    $this->ventas->descontar($pieza, null);

    expect($this->ventas->pieza($pieza)->estadoComercial)->toBe('vendida')
        ->and(motivosComerciales($pieza))->toBe(['Vendida por el sistema anterior'])
        ->and($this->ventas->candidatas(99001, $this->catalogoId))->toBe([]);
});

it('descontar dos veces la misma venta del sistema anterior no cambia nada', function (): void {
    $pieza = ($this->enEstante)();

    $this->ventas->descontar($pieza, null);
    $this->ventas->descontar($pieza, null);

    expect(motivosComerciales($pieza))->toHaveCount(1);
});

it('descontar una pieza vendida en este sistema se rechaza', function (): void {
    $pieza = ($this->enEstante)();
    vendidaEnEsteSistema($pieza);

    expect(reglaViolada(fn () => $this->ventas->descontar($pieza, null)))->toBe('pieza_no_disponible');
});

it('descontar una pieza reservada o comprometida se rechaza', function (EstadoComercialPieza $estado): void {
    $pieza = ($this->enEstante)();
    Pieza::query()->findOrFail($pieza)->forceFill(['estado_comercial' => $estado])->save();

    expect(reglaViolada(fn () => $this->ventas->descontar($pieza, null)))->toBe('pieza_no_disponible')
        ->and(Pieza::query()->findOrFail($pieza)->estado_comercial)->toBe($estado);
})->with([EstadoComercialPieza::Reservada, EstadoComercialPieza::Comprometida]);

it('si la venta se deshace en el sistema anterior, la pieza vuelve a estar disponible', function (): void {
    $pieza = ($this->enEstante)();
    $this->ventas->descontar($pieza, null);

    $this->ventas->devolver($pieza, null);

    expect($this->ventas->pieza($pieza)->estadoComercial)->toBe('disponible')
        ->and(motivosComerciales($pieza))->toBe(['Vendida por el sistema anterior', 'Venta deshecha en el sistema anterior'])
        ->and($this->ventas->candidatas(99001, $this->catalogoId))->toHaveCount(1);
});

it('devolver una pieza que ya está disponible no cambia nada', function (): void {
    $pieza = ($this->enEstante)();
    $this->ventas->descontar($pieza, null);
    $this->ventas->devolver($pieza, null);

    $this->ventas->devolver($pieza, null);

    expect(motivosComerciales($pieza))->toHaveCount(2)
        ->and($this->ventas->pieza($pieza)->estadoComercial)->toBe('disponible');
});

it('una venta hecha en este sistema no se deshace desde el sistema anterior', function (): void {
    $pieza = ($this->enEstante)();
    vendidaEnEsteSistema($pieza);

    expect(reglaViolada(fn () => $this->ventas->devolver($pieza, null)))->toBe('venta_de_este_sistema')
        ->and($this->ventas->pieza($pieza)->estadoComercial)->toBe('vendida');
});

it('una pieza que no está en el stock no se puede descontar ni se encuentra', function (): void {
    expect(reglaViolada(fn () => $this->ventas->descontar(4242, null)))->toBe('pieza_inexistente')
        ->and(reglaViolada(fn () => $this->ventas->devolver(4242, null)))->toBe('pieza_inexistente')
        ->and($this->ventas->pieza(4242))->toBeNull();
});
