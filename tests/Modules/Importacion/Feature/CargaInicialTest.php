<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Importacion\Application\Actions\ApplyImportacionAction;
use App\Modules\Importacion\Application\Actions\PrepareImportacionAction;
use App\Modules\Importacion\Application\Data\ImportarArchivoData;
use App\Modules\Importacion\Domain\Enums\EstadoFila;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Models\Importacion;
use App\Modules\Importacion\Domain\Models\ImportacionFila;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Importacion\Support\Planillas;

/*
| E1-IMP-03, 04 y 05 de punta a punta, con los módulos reales: casos con su RP y su trámite, el stock en sus
| estanterías con su oblea, y las posiciones del predio con las piezas sugeridas. Planillas inventadas con las
| columnas del sistema actual (estructura-sistema.md §2.1, §2.2 y §7).
*/

beforeEach(function (): void {
    sembrarBase();
    $this->quien = User::factory()->create();
    DB::table('ubicaciones_funciones')->insert(['ubicacion_id' => ubicacion('Ruta')->id, 'funcion' => 'guarda_autopartes']);
});

afterEach(fn () => Planillas::limpiar());

const CASOS = ['Alta 04d', 'Fecha', 'Recupero', 'Tracking', 'IPV', 'F04D', 'Marca', 'Modelo', 'Dominio', 'Caso Complicado'];

/** @param  list<list<string>>  $filas */
function correr(TipoImportacion $tipo, array $filas, ?int $ubicacionId = null, ?string $desde = null): Importacion
{
    $importacion = app(PrepareImportacionAction::class)->execute(
        new ImportarArchivoData($tipo, Planillas::csv($filas), 'planilla.csv', null, $ubicacionId, $desde),
        test()->quien->id,
    );

    return app(ApplyImportacionAction::class)->execute($importacion->uuid, test()->quien->id);
}

/** @return list<array{codigo: string, detalle: string}> */
function erroresDeLaFila(Importacion $importacion, int $numero): array
{
    return ImportacionFila::query()->where(['importacion_id' => $importacion->id, 'numero_fila' => $numero])->sole()->errores ?? [];
}

it('los casos entran con su RP sin renumerar, su tipo y su trámite en el estado en que estaban', function (): void {
    $corrida = correr(TipoImportacion::Casos, [
        CASOS,
        ['91001', '10/05/2024', '1', '', 'Sí', '', 'Marca Ficticia', 'Modelo Uno', 'ZZ101ZZ', ''],
        ['91002', '11/05/2024', '0', 'Se envió la planilla de individualización', '', 'Sí', 'Marca Ficticia', 'Modelo Uno', 'ZZ102ZZ', 'Sí'],
        ['91003', '12/05/2024', '', '', 'Sí', '', '', '', 'ZZ103ZZ', ''],
    ]);
    $casos = DB::table('casos')->whereIn('rp', [91001, 91002, 91003])->orderBy('rp')->get();
    $tramites = DB::table('tramites')->whereIn('caso_id', $casos->pluck('id'))->pluck('estado', 'caso_id');

    expect($corrida->filas_ok)->toBe(3)
        ->and($casos->pluck('tipo_caso')->all())->toBe(['ipv', 'baja_04d', 'ipv'])
        ->and($casos->pluck('complicado')->map(fn ($c) => (bool) $c)->all())->toBe([false, true, false])
        ->and($casos->pluck('fecha_alta')->all())->toBe(['2024-05-10', '2024-05-11', '2024-05-12'])
        ->and($casos->map(fn ($c) => $tramites[$c->id] ?? null)->all())->toBe(['finalizado', 'enviado', 'armando']);
});

it('con el filtro por fecha los casos más viejos quedan salteados y no se cargan', function (): void {
    $corrida = correr(TipoImportacion::Casos, [
        CASOS,
        ['91011', '31/12/2019', '', '', 'Sí', '', '', '', 'ZZ111ZZ', ''],
        ['91012', '02/01/2020', '', '', 'Sí', '', '', '', 'ZZ112ZZ', ''],
    ], desde: '2020-01-01');

    expect([$corrida->filas_ok, $corrida->filas_omitidas, $corrida->filas_error])->toBe([1, 1, 0])
        ->and(DB::table('casos')->whereIn('rp', [91011, 91012])->pluck('rp')->all())->toBe([91012]);
});

it('el mismo RP en otro archivo no se vuelve a cargar ni se pisa', function (): void {
    correr(TipoImportacion::Casos, [CASOS, ['91021', '', '', '', 'Sí', '', '', '', 'ZZ121ZZ', '']]);
    $segunda = correr(TipoImportacion::Casos, [CASOS, ['91021', '', '', '', '', 'Sí', '', '', 'ZZ999ZZ', '']]);
    $fila = ImportacionFila::query()->where('importacion_id', $segunda->id)->sole();

    expect(DB::table('casos')->where('rp', 91021)->count())->toBe(1)
        ->and(DB::table('casos')->where('rp', 91021)->value('tipo_caso'))->toBe('ipv')
        ->and($fila->estado)->toBe(EstadoFila::Aplicada)
        ->and(array_column($fila->avisos ?? [], 'codigo'))->toBe(['caso_ya_cargado']);
});

it('un caso con un dominio inválido se rechaza con su motivo y no deja nada a medias', function (): void {
    $corrida = correr(TipoImportacion::Casos, [CASOS, ['91031', '', '', '', 'Sí', '', '', '', 'Z!Z', '']]);

    expect($corrida->filas_error)->toBe(1)
        ->and(array_column(erroresDeLaFila($corrida, 2), 'codigo'))->toBe(['dominio_invalido'])
        ->and(DB::table('casos')->where('rp', 91031)->exists())->toBeFalse();
});

it('el stock entra en la estantería con el nombre de hoy y con su oblea tal como vino', function (): void {
    correr(TipoImportacion::Casos, [CASOS, ['91041', '', '', '', 'Sí', '', '', '', 'ZZ141ZZ', '']]);
    $corrida = correr(TipoImportacion::Stock, [
        ['Pieza', 'Oblea', 'Ubicación', 'RP', 'Tipo Stock'],
        ['Alternador', '0009900041', 'Estante Ficticio 1', '91041', 'Con RUDAC'],
        ['Motor de Arranque', '', 'Estante Ficticio 1', '91041', 'Sin documentación'],
    ], ubicacion('Ruta')->id);
    $piezas = DB::table('piezas')->where('rp', 91041)->orderBy('id')->get();

    expect($corrida->filas_ok)->toBe(2)
        ->and($piezas)->toHaveCount(2)
        ->and($piezas->pluck('con_documentacion')->map(fn ($c) => (bool) $c)->all())->toBe([true, false])
        ->and(DB::table('estanterias')->where(['ubicacion_id' => ubicacion('Ruta')->id, 'nombre' => 'Estante Ficticio 1'])->count())->toBe(1)
        ->and($piezas->pluck('estanteria_id')->unique()->count())->toBe(1)
        ->and(DB::table('obleas')->where('pieza_id', $piezas[0]->id)->value('numero_leido'))->toBe('0009900041');
});

it('la misma oblea sin ceros en dos piezas no se carga: va al informe para que decida el cliente', function (): void {
    correr(TipoImportacion::Casos, [CASOS, ['91051', '', '', '', 'Sí', '', '', '', 'ZZ151ZZ', '']]);
    $mismoArchivo = correr(TipoImportacion::Stock, [
        ['Pieza', 'Oblea', 'Ubicación', 'RP'],
        ['Alternador', '0009900051', 'Estante Ficticio 2', '91051'],
        ['Motor de Arranque', '09900051', 'Estante Ficticio 2', '91051'],
    ], ubicacion('Ruta')->id);
    correr(TipoImportacion::Stock, [['Pieza', 'Oblea', 'Ubicación', 'RP'], ['Alternador', '0009900052', 'Estante Ficticio 2', '91051']], ubicacion('Ruta')->id);
    $otroArchivo = correr(TipoImportacion::Stock, [['Pieza', 'Oblea', 'Ubicación', 'RP'], ['Motor de Arranque', '09900052', 'Estante Ficticio 2', '91051']], ubicacion('Ruta')->id);

    expect($mismoArchivo->filas_error)->toBe(2)
        ->and(array_column(erroresDeLaFila($mismoArchivo, 2), 'codigo'))->toBe(['duplicada_oblea'])
        ->and(array_column(erroresDeLaFila($otroArchivo, 2), 'codigo'))->toBe(['oblea_de_otra_pieza'])
        ->and(DB::table('piezas')->where('rp', 91051)->count())->toBe(1);
});

it('una pieza que no coincide con el catálogo o un RP que no está cargado se rechazan', function (): void {
    $corrida = correr(TipoImportacion::Stock, [
        ['Pieza', 'Oblea', 'Ubicación', 'RP'],
        ['Pieza Inventada Que No Existe', '', 'Estante Ficticio 3', '91061'],
        ['Alternador', '', 'Estante Ficticio 3', '91069'],
    ], ubicacion('Ruta')->id);

    expect(array_column(erroresDeLaFila($corrida, 2), 'codigo'))->toBe(['pieza_sin_equivalencia'])
        ->and(array_column(erroresDeLaFila($corrida, 3), 'codigo'))->toBe(['caso_inexistente']);
});

it('las posiciones ubican cada vehículo en su sector del predio y le cargan las piezas sugeridas una sola vez', function (): void {
    DB::table('piezas_catalogo')->whereIn('codigo_oficial', ['0010', '0190'])->update(['activo' => true]);
    sectorDePrueba('A', 1, tope: 1);
    correr(TipoImportacion::Casos, [['Alta 04d', 'IPV', 'Dominio', 'Tipo'], ['91071', 'Sí', 'ZZ171ZZ', 'Auto'], ['91072', 'Sí', 'ZZ172ZZ', 'Automóvil']]);
    $planilla = [['RP', 'Zona', 'Sector', 'Dominio'], ['91071', 'A', '1', 'ZZ171ZZ'], ['91072', 'a', '1', 'ZZ000ZZ']];

    $corrida = correr(TipoImportacion::PosicionesSector, $planilla, ubicacion('La Loma')->id);
    $casos = DB::table('casos')->whereIn('rp', [91071, 91072])->pluck('id', 'rp');
    $sugeridas = fn (): int => DB::table('piezas')->whereIn('caso_id', $casos)->where('confirmacion', 'sugerida')->count();
    $antes = $sugeridas();
    correr(TipoImportacion::PosicionesSector, [...$planilla, ['91071', 'A', '1', '']], ubicacion('La Loma')->id);
    $segunda = ImportacionFila::query()->where('importacion_id', $corrida->id)->where('numero_fila', 3)->sole();

    expect($corrida->filas_ok)->toBe(2)
        ->and(DB::table('ubicaciones_vehiculo')->whereIn('caso_id', $casos)->count())->toBe(2)
        ->and(array_column($segunda->avisos ?? [], 'codigo'))->toBe(['tope_superado', 'dominio_distinto'])
        ->and($antes)->toBeGreaterThan(0)
        ->and($sugeridas())->toBe($antes);
});

it('una posición de un RP que no está cargado se rechaza sin cortar las demás', function (): void {
    sectorDePrueba('A', 1, tope: 5);
    correr(TipoImportacion::Casos, [['Alta 04d', 'IPV', 'Tipo'], ['91081', 'Sí', 'Camioneta']]);

    $corrida = correr(TipoImportacion::PosicionesSector, [['RP', 'Zona', 'Sector'], ['91089', 'A', '1'], ['91081', 'A', '1']], ubicacion('La Loma')->id);

    expect([$corrida->filas_ok, $corrida->filas_error])->toBe([1, 1])
        ->and(array_column(erroresDeLaFila($corrida, 2), 'codigo'))->toBe(['caso_inexistente']);
});

it('un caso sin tipo de vehículo queda ubicado igual, sin sugeridas y con su aviso', function (): void {
    sectorDePrueba('A', 1, tope: 5);
    correr(TipoImportacion::Casos, [['Alta 04d', 'IPV'], ['91091', 'Sí']]);

    $corrida = correr(TipoImportacion::PosicionesSector, [['RP', 'Zona', 'Sector'], ['91091', 'A', '1']], ubicacion('La Loma')->id);
    $fila = ImportacionFila::query()->where('importacion_id', $corrida->id)->sole();
    $caso = DB::table('casos')->where('rp', 91091)->value('id');

    expect($corrida->filas_ok)->toBe(1)
        ->and(array_column($fila->avisos ?? [], 'codigo'))->toBe(['sin_piezas_sugeridas'])
        ->and(DB::table('ubicaciones_vehiculo')->where('caso_id', $caso)->exists())->toBeTrue()
        ->and(DB::table('piezas')->where('caso_id', $caso)->exists())->toBeFalse();
});
