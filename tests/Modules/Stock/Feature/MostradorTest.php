<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\Combustible;
use App\Modules\Casos\Domain\Models\Marca;
use App\Modules\Casos\Domain\Models\Modelo;
use App\Modules\Stock\Application\Actions\RegisterPiezaAction;
use App\Modules\Stock\Application\Data\NuevaPieza;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use App\Modules\Tramites\Contracts\ObleaDePieza;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Tests\Modules\Stock\Support\Piezas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->capot = PiezaCatalogo::factory()->create(['descripcion' => 'CAPOT DE PRUEBA'])->id;
    $this->buscar = fn (array $filtros = []) => $this->getJson('/api/v1/stock/mostrador?'.http_build_query($filtros))->assertOk();
});

function vehiculoDelMostrador(int $casoId, ?int $anio = 2015, string $modelo = 'Modelo Uno'): Modelo
{
    $marca = Marca::query()->firstOrCreate(['nombre' => 'Marca Ficticia']);
    $fila = Modelo::query()->firstOrCreate(['marca_id' => $marca->id, 'nombre' => $modelo]);
    casoConId($casoId)->vehiculo()->update([
        'marca_id' => $marca->id, 'modelo_id' => $fila->id, 'anio' => $anio, 'submodelo' => '1.6',
        'combustible_id' => Combustible::query()->firstOrCreate(['nombre' => 'Combustible Ficticio'])->id,
    ]);

    return $fila;
}

it('dice que la pieza está, en qué vehículo y en qué lugar, sin que nadie la haya desarmado', function (): void {
    vehiculoDelMostrador(1);
    ubicarVehiculo(1, sectorDePrueba(letra: 'C', numero: 3));
    Piezas::nueva(casoId: 1, rp: 900001, catalogoId: $this->capot);
    actingAsRolInicial('Vendedor');

    ($this->buscar)(['pieza_catalogo_id' => $this->capot])
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nombre', 'CAPOT DE PRUEBA')
        ->assertJsonPath('data.0.rp', 900001)
        ->assertJsonPath('data.0.donde', 'vehiculo')
        ->assertJsonPath('data.0.ubicacion', 'La Loma · C-3')
        ->assertJsonPath('data.0.confirmacion', 'sugerida')
        ->assertJsonPath('data.0.pendiente_de_habilitacion', true)
        ->assertJsonPath('data.0.vehiculo.modelo', 'Modelo Uno');
    $this->getJson('/api/v1/stock/mostrador/opciones')->assertOk()
        ->assertJsonPath('data.ubicaciones', [['id' => ubicacion('La Loma')->id, 'nombre' => 'La Loma']]);
});

it('no muestra precio ni reservas en esta entrega', function (): void {
    Piezas::nueva(catalogoId: $this->capot);
    actingAsRolInicial('Vendedor');

    expect(array_keys(($this->buscar)()->json('data.0')))->toBe([
        'uuid', 'nombre', 'rp', 'oblea', 'codigo_historico', 'vehiculo', 'grupo', 'donde', 'ubicacion', 'confirmacion', 'con_documentacion',
        'situacion', 'estado_conservacion', 'pendiente_de_habilitacion', 'paso_del_tramite', 'foto_url', 'foto_url_miniatura', 'foto_es_del_vehiculo',
    ]);
});

it('primero lo que está en estantería y después lo puesto en los vehículos', function (): void {
    $estante = Estanteria::query()->create(['ubicacion_id' => ubicacion('Ruta')->id, 'nombre' => 'B4', 'tipo' => 'estanteria', 'activo' => true]);
    Piezas::nueva(casoId: 1, rp: 900001, catalogoId: $this->capot);
    Piezas::nueva(casoId: 2, rp: 900002, catalogoId: $this->capot, estanteriaId: $estante->id);
    actingAsRolInicial('Buscador');

    expect(($this->buscar)()->json('data.*.ubicacion'))->toBe(['Ruta · B4', 'Sin ubicación cargada']);
});

it('busca por RP, vehículo, versión, combustible, ubicación y código histórico', function (): void {
    $modelo = vehiculoDelMostrador(1);
    vehiculoDelMostrador(2, modelo: 'Modelo Dos');
    $sector = sectorDePrueba();
    ubicarVehiculo(1, $sector);
    Piezas::nueva(casoId: 1, rp: 900001, catalogoId: $this->capot);
    Piezas::nueva(casoId: 2, rp: 900002, catalogoId: $this->capot);
    app(RegisterPiezaAction::class)->execute(new NuevaPieza(null, null, $this->capot, false, OrigenPieza::Migracion, codigoInternoLegado: '*77*'), null);
    actingAsRolInicial('Vendedor');

    expect(($this->buscar)()->json('meta.total'))->toBe(3);
    foreach ([
        ['rp' => 900001], ['modelo_id' => $modelo->id], ['marca_id' => $modelo->marca_id, 'modelo_id' => $modelo->id, 'version' => '1.6', 'combustible' => 'Combustible Ficticio'],
        ['ubicacion_id' => ubicacion('La Loma')->id], ['sector_id' => $sector->id],
    ] as $filtros) {
        expect(($this->buscar)($filtros)->json('data.*.rp'))->toBe([900001]);
    }
    ($this->buscar)(['codigo_historico' => '*77*'])->assertJsonCount(1, 'data')->assertJsonPath('data.0.rp', null);
});

it('buscando por año, los que no tienen el año cargado aparecen al final y no se esconden', function (): void {
    vehiculoDelMostrador(1, anio: null);
    vehiculoDelMostrador(2, anio: 2015);
    vehiculoDelMostrador(3, anio: 2010);
    foreach ([1, 2, 3] as $caso) {
        Piezas::nueva(casoId: $caso, rp: 900000 + $caso, catalogoId: $this->capot);
    }
    actingAsRolInicial('Vendedor');

    expect(($this->buscar)(['anio' => 2015])->json('data.*.rp'))->toBe([900002, 900001]);
});

it('encuentra la oblea aunque se escriba sin los ceros', function (): void {
    $pieza = Piezas::nueva(catalogoId: $this->capot);
    app()->instance(ObleasDePiezas::class, new class($pieza->id) implements ObleasDePiezas
    {
        public function __construct(private int $piezaId) {}

        public function numeros(array $piezaIds): array
        {
            return [$this->piezaId => '0000123456'];
        }

        public function deLaPieza(int $piezaId): ?ObleaDePieza
        {
            return null;
        }
    });
    $this->artisan('mostrador:reconstruir')->assertSuccessful();
    actingAsRolInicial('Vendedor');

    ($this->buscar)(['oblea' => '123456'])->assertJsonCount(1, 'data')->assertJsonPath('data.0.oblea', '0000123456');
});

it('mover el vehículo actualiza dónde está cada una de sus piezas', function (): void {
    Piezas::nueva(casoId: 1, catalogoId: $this->capot);
    ubicarVehiculo(1, sectorDePrueba(numero: 1));
    ubicarVehiculo(1, sectorDePrueba(numero: 2));

    expect(MostradorPieza::query()->sole()->etiqueta_ubicacion)->toBe('La Loma · A-2');
});

it('la pieza descartada no aparece en el mostrador', function (): void {
    Piezas::nueva(catalogoId: $this->capot, confirmacion: ConfirmacionPieza::Descartada);

    expect(MostradorPieza::query()->count())->toBe(0);
});

it('reproyectar no cambia nada si la fuente no cambió, y verificar corrige lo que se desvió', function (): void {
    Piezas::nueva(catalogoId: $this->capot);
    $this->artisan('mostrador:verificar')->expectsOutputToContain('Filas corregidas: 0.')->assertSuccessful();

    casoConId(1)->vehiculo()->update(['anio' => 1999]);
    $this->artisan('mostrador:verificar')->expectsOutputToContain('Filas corregidas: 1.')->assertSuccessful();
    expect(MostradorPieza::query()->sole()->anio)->toBe(1999);
});

it('las opciones para buscar salen de lo que hay en el stock', function (): void {
    $modelo = vehiculoDelMostrador(1);
    Piezas::nueva(casoId: 1, catalogoId: $this->capot);
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/stock/mostrador/opciones')->assertOk()
        ->assertJsonPath('data.piezas', [['id' => $this->capot, 'nombre' => 'CAPOT DE PRUEBA']])
        ->assertJsonPath('data.modelos', [['id' => $modelo->id, 'nombre' => 'Modelo Uno', 'marca_id' => $modelo->marca_id]])
        ->assertJsonPath('data.ubicaciones', []);
});

it('solo consulta el stock quien tiene el permiso', function (): void {
    actingAsRolInicial('Predio');

    $this->getJson('/api/v1/stock/mostrador')->assertForbidden();
    $this->getJson('/api/v1/stock/mostrador/opciones')->assertForbidden();
});

it('corregir la marca, el modelo o el año en la ficha del vehículo actualiza la consulta', function (): void {
    rpDesdeElRangoDePrueba();
    actingAsRolInicial('Administración');
    $caso = $this->postJson('/api/v1/casos', ['tipo_caso' => 'baja_04d', 'vehiculo' => ['dominio' => 'ZZ999ZZ', 'anio' => 2015]])->assertCreated()->json('data');
    $casoId = Caso::query()->where('uuid', $caso['uuid'])->sole()->id;
    Piezas::nueva(casoId: $casoId, rp: $caso['rp'], catalogoId: $this->capot);
    $marca = Marca::query()->create(['nombre' => 'Marca Corregida']);
    $modelo = Modelo::query()->create(['marca_id' => $marca->id, 'nombre' => 'Modelo Corregido']);

    $this->putJson("/api/v1/casos/{$caso['uuid']}", ['tipo_caso' => 'baja_04d', 'vehiculo' => [
        'dominio' => 'ZZ999ZZ', 'marca_id' => $marca->id, 'modelo_id' => $modelo->id, 'anio' => 2018,
    ]])->assertOk();

    actingAsRolInicial('Vendedor');
    ($this->buscar)(['modelo_id' => $modelo->id, 'anio' => 2018])->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.vehiculo.marca', 'Marca Corregida')->assertJsonPath('data.0.vehiculo.anio', 2018);
    ($this->buscar)(['anio' => 2015])->assertJsonCount(0, 'data');
});
