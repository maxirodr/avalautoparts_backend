<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Models\Marca;
use App\Modules\Casos\Domain\Models\Modelo;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Stock\Domain\Models\CodigoEquivalencia;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\Stock\Support\Piezas;

/*
| E2-ORD-06 · §6.5 «la misma pieza que sirve en varios modelos lleva el mismo código, con su rango de años. La tabla la
| arman ustedes con su experiencia; queda a la vista de los vendedores y se amplía con el uso». H-VEN-05.
*/

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->capot = PiezaCatalogo::factory()->create(['descripcion' => 'CAPOT DE PRUEBA'])->id;
    $marca = Marca::query()->firstOrCreate(['nombre' => 'Marca Ficticia']);
    $this->uno = Modelo::query()->create(['marca_id' => $marca->id, 'nombre' => 'Modelo Uno']);
    $this->dos = Modelo::query()->create(['marca_id' => $marca->id, 'nombre' => 'Modelo Dos']);
    $this->codigo = fn (array $cambios = []): array => [
        'uuid' => (string) Str::uuid7(),
        'codigo' => 'eq-capot',
        'pieza_catalogo_id' => $this->capot,
        'descripcion' => 'Capot de la plataforma compartida',
        'modelos' => [
            ['modelo_id' => $this->uno->id, 'anio_desde' => 2012, 'anio_hasta' => 2018],
            ['modelo_id' => $this->dos->id, 'anio_desde' => 2008, 'anio_hasta' => 2011, 'nota' => 'Cambia el pestillo'],
        ],
        ...$cambios,
    ];
});

function vehiculoConModelo(int $casoId, Modelo $modelo, int $anio): void
{
    casoConId($casoId)->vehiculo()->update(['marca_id' => $modelo->marca_id, 'modelo_id' => $modelo->id, 'anio' => $anio]);
}

it('la tabla arranca vacía', function (): void {
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/stock/equivalencias')->assertOk()->assertJsonCount(0, 'data');
});

it('supervisión arma un código con sus modelos y rangos de años, y queda a la vista de los vendedores', function (): void {
    actingAsRolInicial('Supervisión y dirección');
    $this->postJson('/api/v1/stock/equivalencias', ($this->codigo)())->assertCreated()
        ->assertJsonPath('data.codigo', 'EQ-CAPOT')
        ->assertJsonPath('data.pieza.nombre', 'CAPOT DE PRUEBA')
        ->assertJsonPath('data.modelos.1.modelo', 'Modelo Dos')
        ->assertJsonPath('data.modelos.1.nota', 'Cambia el pestillo');

    actingAsRolInicial('Vendedor');
    $this->getJson('/api/v1/stock/equivalencias?modelo_id='.$this->dos->id)->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.modelos.0.marca', 'Marca Ficticia')
        ->assertJsonPath('data.0.modelos.0.anio_desde', 2012)
        ->assertJsonPath('data.0.modelos.0.anio_hasta', 2018);
    $this->getJson('/api/v1/stock/equivalencias/opciones')->assertOk()
        ->assertJsonFragment(['marca' => 'Marca Ficticia', 'modelo' => 'Modelo Uno', 'modelo_id' => $this->uno->id, 'marca_id' => $this->uno->marca_id]);
});

it('reenviar el alta no duplica el código', function (): void {
    actingAsRolInicial('Supervisión y dirección');
    $alta = ($this->codigo)();

    $this->postJson('/api/v1/stock/equivalencias', $alta)->assertCreated();
    $this->postJson('/api/v1/stock/equivalencias', $alta)->assertCreated();

    expect(CodigoEquivalencia::query()->count())->toBe(1);
});

it('se amplía con el uso: editar el código reemplaza sus modelos, y se puede eliminar', function (): void {
    actingAsRolInicial('Supervisión y dirección');
    $uuid = $this->postJson('/api/v1/stock/equivalencias', ($this->codigo)())->json('data.uuid');

    $this->putJson("/api/v1/stock/equivalencias/{$uuid}", Arr::except(($this->codigo)(['modelos' => [
        ['modelo_id' => $this->uno->id, 'anio_desde' => 2010, 'anio_hasta' => 2020],
    ]]), 'uuid'))->assertOk()->assertJsonCount(1, 'data.modelos')->assertJsonPath('data.modelos.0.anio_desde', 2010);
    expect(DB::table('codigos_equivalencia_items')->count())->toBe(1);

    $this->deleteJson("/api/v1/stock/equivalencias/{$uuid}")->assertOk();
    expect(CodigoEquivalencia::query()->count())->toBe(0)->and(DB::table('codigos_equivalencia_items')->count())->toBe(0);
});

it('no acepta un código mal armado', function (array $cambios, string $regla): void {
    actingAsRolInicial('Supervisión y dirección');
    $this->postJson('/api/v1/stock/equivalencias', ($this->codigo)(['codigo' => 'EQ-YA-ESTA']))->assertCreated();

    $this->postJson('/api/v1/stock/equivalencias', ($this->codigo)($cambios))->assertUnprocessable()->assertJsonPath('errors.regla', $regla);
})->with([
    'el nombre ya lo usa otro código' => [fn () => ['codigo' => 'eq-ya-esta'], 'codigo_repetido'],
    'la pieza no está en el catálogo' => [fn () => ['pieza_catalogo_id' => 999_999], 'pieza_inexistente'],
    'un modelo que no existe' => [fn () => ['modelos' => [['modelo_id' => 999_999, 'anio_desde' => 2010, 'anio_hasta' => 2012]]], 'modelo_inexistente'],
    'el año desde es posterior al hasta' => [fn () => ['modelos' => [['modelo_id' => test()->uno->id, 'anio_desde' => 2015, 'anio_hasta' => 2012]]], 'rango_de_anios_invertido'],
    'el mismo modelo dos veces con los mismos años' => [fn () => ['modelos' => [
        ['modelo_id' => test()->uno->id, 'anio_desde' => 2010, 'anio_hasta' => 2012],
        ['modelo_id' => test()->uno->id, 'anio_desde' => 2010, 'anio_hasta' => 2012],
    ]], 'modelo_repetido'],
]);

it('pide al menos un modelo, y dice en castellano qué falta', function (): void {
    actingAsRolInicial('Supervisión y dirección');

    $this->postJson('/api/v1/stock/equivalencias', ($this->codigo)(['modelos' => [], 'codigo' => '']))->assertUnprocessable()
        ->assertJsonPath('errors.modelos.0', 'Cargá al menos un modelo al que le sirve la pieza.')
        ->assertJsonPath('errors.codigo.0', 'Escribí el código de equivalencia.');
});

it('solo quien tiene el casillero de equivalencias arma la tabla', function (string $rol): void {
    $existente = CodigoEquivalencia::query()->create(['codigo' => 'EQ-X', 'pieza_catalogo_id' => $this->capot]);
    actingAsRolInicial($rol);

    $this->postJson('/api/v1/stock/equivalencias', ($this->codigo)())->assertForbidden();
    $this->putJson("/api/v1/stock/equivalencias/{$existente->uuid}", Arr::except(($this->codigo)(), 'uuid'))->assertForbidden();
    $this->deleteJson("/api/v1/stock/equivalencias/{$existente->uuid}")->assertForbidden();
    expect(CodigoEquivalencia::query()->count())->toBe(1);
})->with(['Vendedor', 'Predio', 'Buscador', 'Depósito y logística', 'Solo lectura']);

it('quien no consulta el stock no ve la tabla ni los equivalentes del mostrador', function (): void {
    $this->actingAs(usuarioConPermisos(['casos.ver', 'ordenes.trabajar']));

    $this->getJson('/api/v1/stock/equivalencias')->assertForbidden();
    $this->getJson('/api/v1/stock/equivalencias/opciones')->assertForbidden();
    $this->getJson("/api/v1/stock/mostrador/equivalentes?pieza_catalogo_id={$this->capot}&modelo_id={$this->uno->id}&anio=2015")->assertForbidden();
});

it('sin sesión no se entra', function (): void {
    $this->getJson('/api/v1/stock/equivalencias')->assertUnauthorized();
    $this->postJson('/api/v1/stock/equivalencias', [])->assertUnauthorized();
});

it('el mostrador muestra las piezas de otros modelos que le sirven igual al vehículo, y no las del mismo modelo y año', function (): void {
    vehiculoConModelo(1, $this->dos, 2010);
    vehiculoConModelo(2, $this->dos, 2005);
    vehiculoConModelo(3, $this->uno, 2015);
    $equivalente = Piezas::nueva(casoId: 1, rp: 900001, catalogoId: $this->capot);
    Piezas::nueva(casoId: 2, rp: 900002, catalogoId: $this->capot);
    Piezas::nueva(casoId: 3, rp: 900003, catalogoId: $this->capot);
    actingAsRolInicial('Supervisión y dirección');
    $this->postJson('/api/v1/stock/equivalencias', ($this->codigo)())->assertCreated();

    actingAsRolInicial('Vendedor');
    $buscar = fn (int $anio) => $this->getJson("/api/v1/stock/mostrador/equivalentes?pieza_catalogo_id={$this->capot}&modelo_id={$this->uno->id}&anio={$anio}")->assertOk();

    $buscar(2015)->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $equivalente->uuid)->assertJsonPath('data.0.vehiculo.modelo', 'Modelo Dos');
    $buscar(2020)->assertJsonCount(0, 'data');
});

it('en una base que ya tiene roles, quien configura los depósitos recibe el casillero de equivalencias, una sola vez', function (): void {
    $migrar = fn () => (require base_path('app/Modules/Identidad/Database/Migrations/2026_12_31_110000_let_roles_that_configure_the_stock_edit_equivalences.php'))->up();
    $quienes = fn (): array => Rol::query()->whereHas('permisos', fn ($q) => $q->where('clave', 'stock.equivalencias'))->orderBy('nombre')->pluck('nombre')->all();
    // Como quedó staging antes de este cambio: ningún rol tiene el casillero.
    Rol::query()->where('nombre', 'Supervisión y dirección')->sole()->permisos()->detach(Permiso::query()->where('clave', 'stock.equivalencias')->sole()->id);
    $persona = usuarioConRolInicial('Supervisión y dirección');
    expect($persona->can('stock.equivalencias'))->toBeFalse();

    $migrar();
    $antes = DB::table('rol_permiso')->count();
    $migrar();

    expect($quienes())->toBe(['Supervisión y dirección'])
        ->and($persona->fresh()->can('stock.equivalencias'))->toBeTrue()
        ->and(DB::table('rol_permiso')->count())->toBe($antes);
});
