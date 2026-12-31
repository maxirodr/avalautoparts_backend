<?php

declare(strict_types=1);

use App\Modules\Ordenes\Contracts\VehiculosMasDesarmados;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Ordenes\Support\Mundo;
use Tests\Modules\Stock\Support\Deposito;

/*
| E2-ORD-12 · §6.5 «con las piezas cargadas por vehículo, el sistema arma solo la lista de los vehículos más desarmados…
| La decisión sigue siendo de supervisores y mandos medios; el sistema pone los datos sobre la mesa». H-SUP-17.
*/

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    $this->estante = Deposito::en('Ruta', 'E1');
});

/**
 * Un vehículo con piezas cargadas: tantas en cada situación. Lo que acá importa es la cuenta, no cómo llegó cada una.
 *
 * @param  array<string, int>  $piezas  situación => cantidad
 * @return list<Pieza>
 */
function vehiculoConPiezas(int $casoId, array $piezas, string $predio = 'La Loma'): array
{
    Mundo::vehiculoEn($casoId, $predio);
    $creadas = [];
    foreach ($piezas as $situacion => $cantidad) {
        for ($i = 0; $i < $cantidad; $i++) {
            $pieza = Mundo::pieza($casoId);
            DB::table('piezas')->where('id', $pieza->id)->update([
                'situacion' => $situacion,
                'estanteria_id' => $situacion === 'en_estanteria' ? test()->estante->id : null,
            ]);
            $creadas[] = $pieza;
        }
    }

    return $creadas;
}

it('arma sola la lista con lo cargado por vehículo, del más desarmado al menos, con cuánto salió y cuánto queda', function (): void {
    vehiculoConPiezas(1, ['puesta' => 3, 'en_estanteria' => 1]);                                        // 25 %
    vehiculoConPiezas(2, ['puesta' => 1, 'desarmada' => 1, 'en_transito' => 1, 'entregada' => 1, 'dada_de_baja' => 1], 'Parque Industrial'); // 80 %
    vehiculoConPiezas(3, ['puesta' => 2, 'entregada' => 2]);                                            // 50 %
    Mundo::entra('Supervisión y dirección', 'Centro');

    $this->getJson('/api/v1/ordenes/mas-desarmados')->assertOk()
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('data.0.vehiculo.rp', 95002)
        ->assertJsonPath('data.0.vehiculo.caso_uuid', casoConId(2)->uuid)
        ->assertJsonPath('data.0.vehiculo.ubicacion', 'Parque Industrial')
        ->assertJsonPath('data.0.porcentaje_desarmado', 80)
        ->assertJsonPath('data.0.piezas', ['total' => 5, 'puestas' => 1, 'desarmadas' => 1, 'en_deposito' => 1, 'entregadas' => 1, 'dadas_de_baja' => 1])
        ->assertJsonPath('data.1.vehiculo.rp', 95003)
        ->assertJsonPath('data.1.porcentaje_desarmado', 50)
        ->assertJsonPath('data.2.vehiculo.rp', 95001)
        ->assertJsonPath('data.2.porcentaje_desarmado', 25);
});

it('a igual parte desarmada va primero el vehículo al que menos piezas le quedan', function (): void {
    vehiculoConPiezas(1, ['puesta' => 2, 'entregada' => 2]);
    vehiculoConPiezas(2, ['puesta' => 1, 'entregada' => 1]);
    Mundo::entra('Supervisión y dirección', 'Centro');

    $this->getJson('/api/v1/ordenes/mas-desarmados')->assertOk()
        ->assertJsonPath('data.0.vehiculo.rp', 95002)->assertJsonPath('data.1.vehiculo.rp', 95001);
});

it('no lista al que no se le sacó nada, al que ya no le queda nada ni al compactado; las descartadas no cuentan', function (): void {
    vehiculoConPiezas(1, ['puesta' => 4]);
    vehiculoConPiezas(2, ['entregada' => 2, 'en_estanteria' => 1]);
    vehiculoConPiezas(3, ['compactada' => 3]);
    $delCuatro = vehiculoConPiezas(4, ['puesta' => 2, 'entregada' => 1]);
    DB::table('piezas')->where('id', $delCuatro[0]->id)->update(['confirmacion' => ConfirmacionPieza::Descartada->value]);
    Mundo::entra('Supervisión y dirección', 'Centro');

    $this->getJson('/api/v1/ordenes/mas-desarmados')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.vehiculo.rp', 95004)
        ->assertJsonPath('data.0.piezas.total', 2)
        ->assertJsonPath('data.0.porcentaje_desarmado', 50);
});

it('dice cuántas órdenes de desarme abiertas tiene el vehículo: las cerradas no cuentan', function (): void {
    [$puesta, $otra] = vehiculoConPiezas(1, ['puesta' => 2, 'entregada' => 1]);
    Mundo::ordenPedida($puesta);
    $cerrada = Mundo::ordenPedida($otra);
    DB::table('ordenes_desarme')->where('id', $cerrada->id)->update(['estado' => 'rechazada']);
    Mundo::entra('Supervisión y dirección', 'Centro');

    $this->getJson('/api/v1/ordenes/mas-desarmados')->assertOk()->assertJsonPath('data.0.ordenes_abiertas', 1);
});

it('se pagina', function (): void {
    foreach ([1, 2, 3] as $casoId) {
        vehiculoConPiezas($casoId, ['puesta' => $casoId, 'entregada' => 1]);
    }
    Mundo::entra('Supervisión y dirección', 'Centro');

    $this->getJson('/api/v1/ordenes/mas-desarmados?per_page=2&page=2')->assertOk()
        ->assertJsonPath('meta.total', 3)->assertJsonPath('meta.last_page', 2)
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.vehiculo.rp', 95003);
});

it('la ve quien supervisa y quien organiza los movimientos; no el vendedor, el buscador ni quien desarma', function (string $rol, int $estado): void {
    vehiculoConPiezas(1, ['puesta' => 1, 'entregada' => 1]);
    Mundo::entra($rol, 'Centro');

    $this->getJson('/api/v1/ordenes/mas-desarmados')->assertStatus($estado);
})->with([
    ['Supervisión y dirección', 200], ['Depósito y logística', 200], ['Solo lectura', 200],
    ['Vendedor', 403], ['Buscador', 403], ['Predio', 403],
]);

it('la lista no decide nada: verla no cambia ninguna pieza ni crea órdenes', function (): void {
    vehiculoConPiezas(1, ['puesta' => 1, 'entregada' => 1]);
    $antes = DB::table('piezas')->orderBy('id')->get(['id', 'situacion', 'updated_at'])->toJson();
    Mundo::entra('Supervisión y dirección', 'Centro');

    $this->getJson('/api/v1/ordenes/mas-desarmados')->assertOk();

    expect(DB::table('piezas')->orderBy('id')->get(['id', 'situacion', 'updated_at'])->toJson())->toBe($antes)
        ->and(DB::table('ordenes_desarme')->count())->toBe(0);
});

it('por contrato, la pantalla de logística y el panel leen cuánto le queda por desarmar a los vehículos que muestran', function (): void {
    vehiculoConPiezas(1, ['puesta' => 4]);
    vehiculoConPiezas(2, ['puesta' => 1, 'en_estanteria' => 3]);
    Mundo::vehiculoEn(3, 'La Loma');

    $cuentas = app(VehiculosMasDesarmados::class)->de([1, 2, 3]);

    expect(array_keys($cuentas))->toBe([1, 2])
        ->and($cuentas[1]->porcentajeDesarmado)->toBe(0)
        ->and($cuentas[1]->piezas['puestas'])->toBe(4)
        ->and($cuentas[2]->porcentajeDesarmado)->toBe(75)
        ->and($cuentas[2]->dondeEsta)->toContain('La Loma');
});
