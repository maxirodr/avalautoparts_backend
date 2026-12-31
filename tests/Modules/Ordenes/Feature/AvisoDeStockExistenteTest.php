<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Models\Marca;
use App\Modules\Casos\Domain\Models\Modelo;
use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Stock\Application\Actions\RecibirEnDepositoAction;
use App\Modules\Stock\Application\Actions\UbicarPiezaAction;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Models\CodigoEquivalencia;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Ordenes\Support\Mundo;
use Tests\Modules\Stock\Support\Deposito;
use Tests\Modules\Stock\Support\Piezas;

/*
| E2-ORD-06 · §6.5 «Aviso de stock existente. Si el vendedor manda a desarmar algo que ya está en el depósito, el sistema
| se lo avisa sin bloquearlo — puede seguir adelante igual, y esa decisión queda registrada». «Para que el aviso sirva
| también entre modelos distintos, el sistema usa códigos de equivalencia… con su rango de años». H-VEN-10.
*/

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    $this->capot = PiezaCatalogo::factory()->create(['descripcion' => 'CAPOT DE PRUEBA'])->id;
    $this->estante = Deposito::en('Ruta', 'E1');
});

function vehiculoFicticio(int $casoId, string $modelo, int $anio, string $predio = 'La Loma'): Modelo
{
    $marca = Marca::query()->firstOrCreate(['nombre' => 'Marca Ficticia']);
    $fila = Modelo::query()->firstOrCreate(['marca_id' => $marca->id, 'nombre' => $modelo]);
    Mundo::vehiculoEn($casoId, $predio);
    casoConId($casoId)->vehiculo()->update(['marca_id' => $marca->id, 'modelo_id' => $fila->id, 'anio' => $anio]);

    return $fila;
}

/** La misma pieza del catálogo, ya sacada de otro vehículo y guardada en la estantería del depósito. */
function yaEnDeposito(int $casoId, int $catalogoId, Estanteria $estante): Pieza
{
    $pieza = Piezas::nueva(casoId: $casoId, rp: 95000 + $casoId, conDocumentacion: false, catalogoId: $catalogoId);
    $quien = usuarioConPermisos([])->id;
    app(RecibirEnDepositoAction::class)->execute($estante->ubicacion_id, 'Ruta', [$pieza->uuid], $quien);

    return app(UbicarPiezaAction::class)->execute($pieza->refresh(), $estante, EstadoConservacion::Bueno, null, $quien);
}

function puesta(int $casoId, int $catalogoId): Pieza
{
    return Piezas::nueva(casoId: $casoId, rp: 95000 + $casoId, conDocumentacion: false, catalogoId: $catalogoId);
}

/** @param  list<array{0: Modelo, 1: int, 2: int}>  $modelos */
function codigoDeEquivalencia(string $codigo, int $catalogoId, array $modelos): CodigoEquivalencia
{
    $fila = CodigoEquivalencia::query()->create(['codigo' => $codigo, 'pieza_catalogo_id' => $catalogoId]);
    foreach ($modelos as [$modelo, $desde, $hasta]) {
        $fila->items()->create(['marca_id' => $modelo->marca_id, 'modelo_id' => $modelo->id, 'anio_desde' => $desde, 'anio_hasta' => $hasta]);
    }

    return $fila;
}

it('avisa que ya hay una igual en el depósito y no crea la orden hasta que el vendedor decide seguir igual', function (): void {
    vehiculoFicticio(1, 'Modelo Uno', 2015);
    vehiculoFicticio(2, 'Modelo Uno', 2015);
    $guardada = yaEnDeposito(2, $this->capot, $this->estante);
    $pieza = puesta(1, $this->capot);
    Mundo::entra('Vendedor', 'Centro');

    $this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()
        ->assertJsonPath('data.piezas.0.pedible', true)
        ->assertJsonPath('data.piezas.0.stock_existente.cantidad', 1)
        ->assertJsonPath('data.piezas.0.stock_existente.piezas.0.uuid', $guardada->uuid)
        ->assertJsonPath('data.piezas.0.stock_existente.piezas.0.equivalente', false)
        ->assertJsonPath('data.piezas.0.stock_existente.piezas.0.vehiculo.modelo', 'Modelo Uno');

    Mundo::pedir($pieza)->assertUnprocessable()->assertJsonPath('errors.regla', 'stock_existente');
    expect(OrdenDesarme::query()->count())->toBe(0);
});

it('con «seguir igual» el pedido entra y la decisión queda en la orden y en el registro de actividad como excepción', function (): void {
    vehiculoFicticio(1, 'Modelo Uno', 2015);
    vehiculoFicticio(2, 'Modelo Uno', 2015);
    yaEnDeposito(2, $this->capot, $this->estante);
    $pieza = puesta(1, $this->capot);
    $vendedor = Mundo::entra('Vendedor', 'Centro');

    Mundo::pedir($pieza, ['seguir_igual' => true])->assertCreated()->assertJsonPath('data.aviso_stock_omitido', true);

    $orden = OrdenDesarme::query()->sole();
    $hecho = DB::table('registro_actividad')->where('accion', 'ordenes.aviso_stock_omitido')->sole();
    expect($orden->aviso_stock_omitido)->toBeTrue()
        ->and((bool) $hecho->excepcion)->toBeTrue()
        ->and((int) $hecho->user_id)->toBe($vendedor->id)
        ->and($hecho->entidad_uuid)->toBe($orden->uuid);
});

it('sin nada igual en el depósito no hay aviso ni excepción, aunque el vendedor mande «seguir igual»', function (): void {
    vehiculoFicticio(1, 'Modelo Uno', 2015);
    $pieza = puesta(1, $this->capot);
    Mundo::entra('Vendedor', 'Centro');

    $this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()
        ->assertJsonPath('data.piezas.0.stock_existente', null);
    Mundo::pedir($pieza, ['seguir_igual' => true])->assertCreated()->assertJsonPath('data.aviso_stock_omitido', false);
    expect(DB::table('registro_actividad')->where('accion', 'ordenes.aviso_stock_omitido')->count())->toBe(0);
});

it('no cuenta como «ya lo tenés» la que sigue puesta en otro vehículo, la de otro año, la de otro modelo ni otra pieza', function (): void {
    vehiculoFicticio(1, 'Modelo Uno', 2015);
    vehiculoFicticio(2, 'Modelo Uno', 2015);
    vehiculoFicticio(3, 'Modelo Uno', 2012);
    vehiculoFicticio(4, 'Modelo Dos', 2015);
    vehiculoFicticio(5, 'Modelo Uno', 2015);
    puesta(2, $this->capot);
    yaEnDeposito(3, $this->capot, $this->estante);
    yaEnDeposito(4, $this->capot, $this->estante);
    yaEnDeposito(5, PiezaCatalogo::factory()->create()->id, $this->estante);
    $pieza = puesta(1, $this->capot);
    Mundo::entra('Vendedor', 'Centro');

    Mundo::pedir($pieza)->assertCreated()->assertJsonPath('data.aviso_stock_omitido', false);
});

it('cuántos años de diferencia cuentan como igual es un parámetro: de arranque, ninguno', function (): void {
    vehiculoFicticio(1, 'Modelo Uno', 2015);
    vehiculoFicticio(3, 'Modelo Uno', 2013);
    yaEnDeposito(3, $this->capot, $this->estante);
    $pieza = puesta(1, $this->capot);
    Mundo::entra('Vendedor', 'Centro');
    $opciones = fn () => $this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk();

    $opciones()->assertJsonPath('data.piezas.0.stock_existente', null);

    Mundo::parametro(OrdenesParametro::AvisoStockAniosDeDiferencia, 2);
    $opciones()->assertJsonPath('data.piezas.0.stock_existente.cantidad', 1);
    Mundo::pedir($pieza)->assertUnprocessable()->assertJsonPath('errors.regla', 'stock_existente');
});

it('avisa también por la de otro modelo cuando comparten un código de equivalencia que cubre los dos años', function (): void {
    $uno = vehiculoFicticio(1, 'Modelo Uno', 2015);
    $dos = vehiculoFicticio(4, 'Modelo Dos', 2010);
    $guardada = yaEnDeposito(4, $this->capot, $this->estante);
    $pieza = puesta(1, $this->capot);
    codigoDeEquivalencia('EQ-CAPOT', $this->capot, [[$uno, 2012, 2018], [$dos, 2008, 2011]]);
    Mundo::entra('Vendedor', 'Centro');

    $this->getJson('/api/v1/ordenes/pedido/opciones?caso_uuid='.casoConId(1)->uuid)->assertOk()
        ->assertJsonPath('data.piezas.0.stock_existente.piezas.0.uuid', $guardada->uuid)
        ->assertJsonPath('data.piezas.0.stock_existente.piezas.0.equivalente', true)
        ->assertJsonPath('data.piezas.0.stock_existente.piezas.0.codigo_equivalencia', 'EQ-CAPOT');
    Mundo::pedir($pieza)->assertUnprocessable()->assertJsonPath('errors.regla', 'stock_existente');
});

it('el código no alcanza si el año del vehículo o el de la pieza guardada quedan fuera de su rango', function (int $anioDelVehiculo, int $anioDeLaGuardada): void {
    $uno = vehiculoFicticio(1, 'Modelo Uno', $anioDelVehiculo);
    $dos = vehiculoFicticio(4, 'Modelo Dos', $anioDeLaGuardada);
    yaEnDeposito(4, $this->capot, $this->estante);
    $pieza = puesta(1, $this->capot);
    codigoDeEquivalencia('EQ-CAPOT', $this->capot, [[$uno, 2012, 2018], [$dos, 2008, 2011]]);
    Mundo::entra('Vendedor', 'Centro');

    Mundo::pedir($pieza)->assertCreated()->assertJsonPath('data.aviso_stock_omitido', false);
})->with([
    'el vehículo es más nuevo que el rango de su modelo' => [2019, 2010],
    'la guardada es más vieja que el rango del suyo' => [2015, 2007],
]);

it('un código de otra pieza del catálogo no hace equivalentes a los capots', function (): void {
    $uno = vehiculoFicticio(1, 'Modelo Uno', 2015);
    $dos = vehiculoFicticio(4, 'Modelo Dos', 2010);
    yaEnDeposito(4, $this->capot, $this->estante);
    $pieza = puesta(1, $this->capot);
    codigoDeEquivalencia('EQ-OTRA', PiezaCatalogo::factory()->create()->id, [[$uno, 2012, 2018], [$dos, 2008, 2011]]);
    Mundo::entra('Vendedor', 'Centro');

    Mundo::pedir($pieza)->assertCreated();
});
