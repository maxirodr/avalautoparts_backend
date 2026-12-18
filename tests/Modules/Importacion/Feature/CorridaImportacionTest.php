<?php

declare(strict_types=1);

use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use App\Modules\Casos\Contracts\RegistroCompanias;
use App\Modules\Importacion\Application\Actions\ApplyImportacionAction;
use App\Modules\Importacion\Application\Actions\PrepareImportacionAction;
use App\Modules\Importacion\Application\Data\ImportarArchivoData;
use App\Modules\Importacion\Application\Queries\InformeImportacionQuery;
use App\Modules\Importacion\Domain\Enums\EstadoFila;
use App\Modules\Importacion\Domain\Enums\EstadoImportacion;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Models\Importacion;
use App\Modules\Importacion\Domain\Models\ImportacionFila;
use App\Modules\Importacion\Domain\Models\MapeoLegado;
use App\Modules\Importacion\Events\ImportacionAplicada;
use Illuminate\Support\Facades\Event;
use Tests\Modules\Importacion\Support\FakeRegistros;
use Tests\Modules\Importacion\Support\Planillas;

afterEach(fn () => Planillas::limpiar());

function preparar(TipoImportacion $tipo, string $ruta): Importacion
{
    return app(PrepareImportacionAction::class)->execute(new ImportarArchivoData($tipo, $ruta, basename($ruta)));
}

function aplicar(Importacion $importacion): Importacion
{
    return app(ApplyImportacionAction::class)->execute($importacion->uuid);
}

it('validar deja la corrida registrada con cada fila y su resultado, sin cargar nada', function (): void {
    $fake = FakeRegistros::instalar();
    $filas = Planillas::companias(2);
    $filas[] = ['', '', '', '', '', 'E9'];

    $importacion = preparar(TipoImportacion::Companias, Planillas::csv($filas));

    expect($importacion->estado)->toBe(EstadoImportacion::ConErrores)
        ->and([$importacion->filas_total, $importacion->filas_ok, $importacion->filas_error])->toBe([3, 2, 1])
        ->and($importacion->archivo_sha256)->toHaveLength(64)
        ->and(ImportacionFila::query()->where('estado', EstadoFila::Error->value)->value('numero_fila'))->toBe(4)
        ->and($fake->llamadas)->toBe(0);
});

it('aplicar carga solo las filas válidas, cada una con su entidad, y deja el informe', function (): void {
    $fake = FakeRegistros::instalar();
    $filas = Planillas::companias(2);
    $filas[] = ['Aseguradora Ficticia 3', '30-1', '', '', '', 'E3'];

    $importacion = aplicar(preparar(TipoImportacion::Companias, Planillas::csv($filas)));
    $informe = app(InformeImportacionQuery::class)->execute($importacion->uuid);

    expect($importacion->estado)->toBe(EstadoImportacion::Aplicada)
        ->and($importacion->aplicada_at)->not->toBeNull()
        ->and($fake->companias)->toHaveCount(2)
        ->and(ImportacionFila::query()->where('estado', EstadoFila::Aplicada->value)->pluck('entidad')->unique()->all())->toBe(['companias'])
        ->and([$informe->leidas, $informe->aplicadas, $informe->rechazadas])->toBe([3, 2, 1])
        ->and($informe->rechazosPorMotivo)->toBe(['invalido_cuit' => 1]);
});

it('volver a correr el mismo archivo no duplica nada', function (): void {
    $fake = FakeRegistros::instalar();
    $ruta = Planillas::csv(Planillas::companias(3));

    $primera = aplicar(preparar(TipoImportacion::Companias, $ruta));
    $llamadas = $fake->llamadas;
    $segunda = aplicar(preparar(TipoImportacion::Companias, $ruta));

    expect($segunda->id)->toBe($primera->id)
        ->and(Importacion::query()->count())->toBe(1)
        ->and(ImportacionFila::query()->count())->toBe(3)
        ->and($fake->llamadas)->toBe($llamadas);
});

it('otro archivo con los mismos ids del sistema actual no vuelve a cargarlos (mapeo legado)', function (): void {
    $fake = FakeRegistros::instalar();
    $sinCuit = [['Razón Social', 'Id'], ['Aseguradora Ficticia Sin Cuit', 'E77']];

    aplicar(preparar(TipoImportacion::Companias, Planillas::csv($sinCuit)));
    aplicar(preparar(TipoImportacion::Companias, Planillas::csv([...$sinCuit, ['Aseguradora Ficticia Nueva', 'E78']])));

    expect($fake->companias)->toHaveCount(2)
        ->and(MapeoLegado::query()->where('entidad_origen', 'compania')->pluck('id_origen')->sort()->values()->all())->toBe(['E77', 'E78'])
        ->and(Importacion::query()->count())->toBe(2);
});

it('si el módulo destino todavía no implementa su Contract, no se aplica nada y se dice por qué', function (): void {
    $importacion = preparar(TipoImportacion::Companias, Planillas::csv(Planillas::companias(1)));

    expect(fn () => aplicar($importacion))->toThrow(ImportacionException::class, 'todavía no está disponible')
        ->and($importacion->refresh()->estado)->toBe(EstadoImportacion::Validada);
})->skip(fn (): bool => app()->bound(RegistroCompanias::class), 'Casos ya implementa RegistroCompanias');

it('un tramitador de una compañía que no está cargada queda rechazado al aplicar, con su motivo', function (): void {
    FakeRegistros::instalar();
    aplicar(preparar(TipoImportacion::Companias, Planillas::csv(Planillas::companias(1))));

    $importacion = aplicar(preparar(TipoImportacion::Tramitadores, Planillas::csv([
        ['Compañía', 'Nombre', 'Mail'],
        ['Aseguradora Ficticia 1', 'Tramitador Ficticio Uno', 'uno@ficticia.test'],
        [Planillas::cuit(1), 'Tramitador Ficticio Dos', 'dos@ficticia.test'],
        ['Aseguradora Que No Existe', 'Tramitador Ficticio Tres', 'tres@ficticia.test'],
    ])));

    $informe = app(InformeImportacionQuery::class)->execute($importacion->uuid);

    expect([$importacion->filas_ok, $importacion->filas_error])->toBe([2, 1])
        ->and($informe->rechazosPorMotivo)->toBe(['compania_inexistente' => 1])
        ->and($informe->filasPorMotivo['compania_inexistente'])->toBe([4]);
});

it('una corrida que se cortó a mitad de camino se retoma con las filas que faltan', function (): void {
    $fake = FakeRegistros::instalar();
    $importacion = preparar(TipoImportacion::MarcasModelos, Planillas::csv([
        ['Marca', 'Modelo'], ['Marca Ficticia', 'Modelo 1'], ['Marca Ficticia', 'Modelo 2'],
    ]));
    ImportacionFila::query()->where('numero_fila', 2)->update(['estado' => EstadoFila::Aplicada->value, 'entidad' => 'modelos', 'entidad_id' => 999]);
    $importacion->update(['estado' => EstadoImportacion::Aplicando]);

    $importacion = aplicar($importacion);

    expect($importacion->estado)->toBe(EstadoImportacion::Aplicada)
        ->and($fake->modelos)->toHaveCount(1)
        ->and(array_values($fake->modelos)[0][1])->toBe('Modelo 2')
        ->and($importacion->filas_ok)->toBe(2);
});

it('marcas y modelos: la marca repetida se carga una vez y cada modelo cuelga de ella', function (): void {
    $fake = FakeRegistros::instalar();

    aplicar(preparar(TipoImportacion::MarcasModelos, Planillas::xlsx(['Vehiculos' => [
        ['Marca', 'Modelo'], ['Marca Ficticia', 'Modelo 1'], ['Marca Ficticia', 'Modelo 2'], ['Otra Marca Ficticia', null],
    ]])));

    expect($fake->marcas)->toHaveCount(2)
        ->and($fake->modelos)->toHaveCount(2)
        ->and(array_unique(array_map(fn (array $m): int => $m[0], $fake->modelos)))->toHaveCount(1);
});

it('al terminar de aplicar publica ImportacionAplicada', function (): void {
    FakeRegistros::instalar();
    Event::fake([ImportacionAplicada::class]);

    $importacion = aplicar(preparar(TipoImportacion::Transportes, Planillas::csv([
        ['Razón Social', 'Propio'], ['Grúas Ficticias', 'Sí'], ['Transportes Ficticios', 'No'],
    ])));

    Event::assertDispatched(
        ImportacionAplicada::class,
        fn (ImportacionAplicada $e): bool => $e->importacionUuid === $importacion->uuid && $e->filasAplicadas === 2 && $e->filasRechazadas === 0,
    );
});

it('una corrida ya aplicada no se vuelve a validar aunque se suba el mismo archivo', function (): void {
    FakeRegistros::instalar();
    $ruta = Planillas::csv(Planillas::companias(1));
    $aplicada = aplicar(preparar(TipoImportacion::Companias, $ruta));

    $otra = preparar(TipoImportacion::Companias, $ruta);

    expect($otra->id)->toBe($aplicada->id)->and($otra->estado)->toBe(EstadoImportacion::Aplicada);
});

it('la grilla de mensajes del tracking se carga como plantillas de Avisos, sin fakes', function (): void {
    $importacion = aplicar(preparar(TipoImportacion::MensajesTracking, Planillas::csv([
        ['Movimiento', 'Mensaje'],
        ['Vehículo retirado', 'Texto ficticio del retiro.'],
        ['Planilla enviada', 'Texto ficticio de la planilla.'],
    ])));

    expect($importacion->estado)->toBe(EstadoImportacion::Aplicada)
        ->and($importacion->filas_ok)->toBe(2)
        ->and(PlantillaAviso::query()->where('canal', Canal::Email->value)->pluck('cuerpo', 'nombre')->all())
        ->toBe(['Vehículo retirado' => 'Texto ficticio del retiro.', 'Planilla enviada' => 'Texto ficticio de la planilla.'])
        ->and(ImportacionFila::query()->where('estado', EstadoFila::Aplicada->value)->pluck('entidad')->unique()->all())->toBe(['plantillas_aviso']);
});
