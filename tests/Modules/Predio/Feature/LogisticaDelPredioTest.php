<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\PredioParaLaLogistica;
use App\Modules\Casos\Contracts\RegistrarCasoPorIdentificar;
use App\Modules\Predio\Application\Services\VeredictoDeRecepcion;
use App\Modules\Tramites\Contracts\TramiteDeCaso;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\Tramites\Support\Bajas;

beforeEach(fn () => sembrarBase());

it('da el veredicto del receptor de cada vehículo, en lote', function (): void {
    Bajas::finalizada(1);
    Bajas::enviada(2);
    casoConId(3, complicado: true);
    casoConId(4, tipoCaso: 'formulario_08');
    casoConId(5, tipoCaso: 'baja_04c');
    casoConId(6);
    $sinIdentificar = app(RegistrarCasoPorIdentificar::class)->registrar((string) Str::uuid7(), null, null, null);
    $ids = [1, 2, 3, 4, 5, 6, $sinIdentificar];

    $aptitudes = app(PredioParaLaLogistica::class)->aptitudes($ids);

    expect($aptitudes)->toBe([
        1 => ['apto' => true, 'motivo' => null],
        2 => ['apto' => false, 'motivo' => 'El trámite de baja está en el ente, esperando la aprobación.'],
        3 => ['apto' => false, 'motivo' => 'Está marcado como Caso Complicado: no se desarma hasta que se levante la marca.'],
        4 => ['apto' => false, 'motivo' => 'Es un 08: se vende entero, no se desarma.'],
        5 => ['apto' => true, 'motivo' => null],
        6 => ['apto' => false, 'motivo' => 'El trámite de baja todavía no está cargado.'],
        $sinIdentificar => ['apto' => false, 'motivo' => 'Está sin identificar: falta que administración complete sus datos.'],
    ]);

    // Es el mismo veredicto que ve el receptor, caso por caso.
    $receptor = app(VeredictoDeRecepcion::class);
    foreach (app(CasoLookup::class)->porIds($ids) as $id => $caso) {
        $uno = $receptor->de($caso);
        expect(['apto' => $uno->apto, 'motivo' => $uno->motivo])->toBe($aptitudes[$id]);
    }
});

it('hace las mismas consultas con dos vehículos que con doce', function (): void {
    $contar = function (array $ids): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(PredioParaLaLogistica::class)->aptitudes($ids);
        $consultas = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $consultas;
    };
    foreach (range(1, 12) as $id) {
        $id % 3 === 0 ? Bajas::finalizada($id) : casoConId($id, complicado: $id % 4 === 0);
    }

    expect($contar(range(1, 12)))->toBe($contar([1, 3]))
        ->and(app(PredioParaLaLogistica::class)->aptitudes([]))->toBe([]);
});

it('el trámite en lote dice lo mismo que de a uno', function (): void {
    Bajas::armando(1);
    Bajas::enviada(2);
    Bajas::finalizada(3);
    casoConId(4, tipoCaso: 'baja_04c');
    casoConId(5);
    $tramite = app(TramiteDeCaso::class);

    $enLote = $tramite->aptitudes(array_values(app(CasoLookup::class)->porIds([1, 2, 3, 4, 5])));

    foreach ([1, 2, 3, 4, 5] as $id) {
        expect($enLote[$id])->toEqual($tramite->aptitud($id));
    }
    expect($tramite->aptitudes([]))->toBe([]);
});

it('da lo que queda libre en cada predio activo, en el orden del cliente', function (): void {
    $a1 = sectorDePrueba(numero: 1, tope: 2, topeZona: 10);
    sectorDePrueba(numero: 2, tope: 3, topeZona: 10);
    casoConId(1);
    ubicarVehiculo(1, $a1);

    $lugares = collect(app(PredioParaLaLogistica::class)->lugaresLibres())->keyBy('nombre');

    expect($lugares['La Loma'])->toMatchArray(['tope' => 10, 'ocupados' => 1, 'libres' => 9])
        ->and(array_keys($lugares['La Loma']))->toBe(['uuid', 'nombre', 'tope', 'ocupados', 'libres']);
});
