<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Importacion\Application\Actions\ApplyImportacionAction;
use App\Modules\Importacion\Application\Actions\PrepareImportacionAction;
use App\Modules\Importacion\Application\Actions\SimulateImportacionAction;
use App\Modules\Importacion\Application\Data\ImportarArchivoData;
use App\Modules\Importacion\Application\Queries\InformeImportacionQuery;
use App\Modules\Importacion\Domain\Enums\EstadoFila;
use App\Modules\Importacion\Domain\Enums\EstadoImportacion;
use App\Modules\Importacion\Domain\Models\ImportacionFila;
use App\Modules\Importacion\Domain\Rules\Fecha;
use Tests\Modules\Importacion\Support\ImportadorDePrueba;
use Tests\Modules\Importacion\Support\Planillas;

afterEach(fn () => Planillas::limpiar());

/** @param  list<list<string>>  $filas */
function planillaDePrueba(array $filas): string
{
    return Planillas::csv([['Nombre', 'Fecha', 'Revisar'], ...$filas]);
}

it('le pasa a cada fila el predio elegido y quién confirmó la corrida', function (): void {
    sembrarBase();
    $importador = ImportadorDePrueba::instalar();
    $ruta = planillaDePrueba([['Uno', '', ''], ['Dos', '', '']]);
    $predio = ubicacion('La Loma')->id;
    [$sube, $confirma] = [User::factory()->create()->id, User::factory()->create()->id];

    $importacion = app(PrepareImportacionAction::class)->execute(
        new ImportarArchivoData(ImportadorDePrueba::TIPO, $ruta, 'p.csv', ubicacionId: $predio),
        usuarioId: $sube,
    );
    app(ApplyImportacionAction::class)->execute($importacion->uuid, $confirma);

    expect($importador->corridas)->toHaveCount(2)
        ->and(array_map(static fn ($c): array => [$c->importacionId, $c->ubicacionId, $c->actorId], $importador->corridas))
        ->each->toBe([$importacion->id, $predio, $confirma]);
});

it('una fila que entra con algo para revisar queda cargada y con su aviso, sin cortar la carga', function (): void {
    ImportadorDePrueba::instalar();
    $ruta = planillaDePrueba([['Uno', '', 'Sí'], ['Dos', '', 'No'], ['Tres', '', '']]);

    $importacion = app(PrepareImportacionAction::class)->execute(new ImportarArchivoData(ImportadorDePrueba::TIPO, $ruta, 'p.csv'));
    $aplicada = app(ApplyImportacionAction::class)->execute($importacion->uuid);
    $informe = app(InformeImportacionQuery::class)->execute($importacion->uuid);
    $conAviso = ImportacionFila::query()->whereNotNull('avisos')->sole();

    expect($aplicada->estado)->toBe(EstadoImportacion::Aplicada)
        ->and([$aplicada->filas_ok, $aplicada->filas_con_aviso])->toBe([3, 1])
        ->and($conAviso->estado)->toBe(EstadoFila::Aplicada)
        ->and($conAviso->numero_fila)->toBe(2)
        ->and($conAviso->avisos)->toBe([['codigo' => 'revisar_a_mano', 'detalle' => 'Entró, pero hay que revisarla.']])
        ->and([$informe->aplicadas, $informe->conAviso])->toBe([3, 1]);
});

it('con un filtro por fecha las filas más viejas quedan salteadas, no rechazadas, y no se cargan', function (): void {
    $importador = ImportadorDePrueba::instalar();
    $ruta = planillaDePrueba([['Vieja', '31/12/2019', ''], ['Del día', '01/01/2020', ''], ['Nueva', '2024-06-15', ''], ['Sin fecha', '', '']]);

    $importacion = app(PrepareImportacionAction::class)->execute(
        new ImportarArchivoData(ImportadorDePrueba::TIPO, $ruta, 'p.csv', desde: '2020-01-01'),
    );
    $aplicada = app(ApplyImportacionAction::class)->execute($importacion->uuid);
    $informe = app(InformeImportacionQuery::class)->execute($importacion->uuid);

    expect($importacion->estado)->toBe(EstadoImportacion::Validada)
        ->and([$importacion->filas_total, $importacion->filas_ok, $importacion->filas_error, $importacion->filas_omitidas])->toBe([4, 3, 0, 1])
        ->and($importacion->desde?->format('Y-m-d'))->toBe('2020-01-01')
        ->and(ImportacionFila::query()->where('estado', EstadoFila::Omitida->value)->pluck('numero_fila')->all())->toBe([2])
        ->and($importador->corridas)->toHaveCount(3)
        ->and($aplicada->filas_error)->toBe(0)
        ->and([$informe->leidas, $informe->omitidas, $informe->rechazadas, $informe->aplicadas])->toBe([4, 1, 0, 3]);
});

it('una fila con error no se saltea por fecha: se rechaza con su motivo', function (): void {
    ImportadorDePrueba::instalar();
    $ruta = planillaDePrueba([['', '31/12/2019', ''], ['Uno', '32/01/2024', '']]);

    $importacion = app(PrepareImportacionAction::class)->execute(
        new ImportarArchivoData(ImportadorDePrueba::TIPO, $ruta, 'p.csv', desde: '2020-01-01'),
    );

    expect([$importacion->filas_error, $importacion->filas_omitidas])->toBe([2, 0])
        ->and(ImportacionFila::query()->orderBy('numero_fila')->pluck('errores')->map(fn ($e) => $e[0]['codigo'])->all())
        ->toBe(['falta_nombre', 'invalido_fecha']);
});

it('el ensayo cuenta las salteadas por fecha aparte de las rechazadas', function (): void {
    ImportadorDePrueba::instalar();
    $ruta = planillaDePrueba([['Vieja', '01/01/2010', ''], ['Nueva', '01/01/2025', ''], ['', '01/01/2025', '']]);

    $informe = app(SimulateImportacionAction::class)->execute(
        new ImportarArchivoData(ImportadorDePrueba::TIPO, $ruta, 'p.csv', desde: '2020-01-01'),
    );

    expect([$informe->leidas, $informe->omitidas, $informe->validas, $informe->rechazadas])->toBe([3, 1, 1, 1]);
});

it('lee fechas como las deja el lector o como se escriben acá, y rechaza las que no existen', function (): void {
    expect(Fecha::normalizar('2026-12-31'))->toBe('2026-12-31')
        ->and(Fecha::normalizar('31/12/2026'))->toBe('2026-12-31')
        ->and(Fecha::normalizar('1/2/2026 10:30'))->toBe('2026-02-01')
        ->and(Fecha::normalizar('2026-03-04 00:00:00'))->toBe('2026-03-04')
        ->and(Fecha::normalizar('31/02/2026'))->toBeNull()
        ->and(Fecha::normalizar('mañana'))->toBeNull();
});
