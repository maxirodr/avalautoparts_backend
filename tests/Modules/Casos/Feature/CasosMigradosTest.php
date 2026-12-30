<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\CasoMigrado;
use App\Modules\Casos\Contracts\NumeracionDelRp;
use App\Modules\Casos\Contracts\RegistroCasosMigrados;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\ParteFormulario;
use App\Modules\Casos\Domain\Enums\TipoFormulario;
use App\Modules\Casos\Domain\Enums\TipoVehiculo;
use App\Modules\Casos\Domain\Enums\Variante08;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\CasoEstadoHistorial;
use App\Modules\Casos\Domain\Models\FormularioBaja;
use App\Modules\Casos\Domain\Models\Marca;
use App\Modules\Casos\Domain\Models\Modelo;
use App\Modules\Casos\Events\CasoRegistrado;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
});

/**
 * Una fila del sistema anterior, con datos inventados.
 *
 * @param  array<string, mixed>  $datos
 */
function filaMigrada(int $rp = 777001, array $datos = []): CasoMigrado
{
    return new CasoMigrado(...[
        'rp' => $rp,
        'tipoCaso' => 'baja_04d',
        'fechaAlta' => '2024-03-15',
        'dominio' => 'zz 123-zz',
        'numeroFormulario04d' => '04D-FICT-0001',
        ...$datos,
    ]);
}

function migrar(CasoMigrado $fila): int
{
    return app(RegistroCasosMigrados::class)->registrar($fila, null)->casoId;
}

it('no renumera el RP migrado y carga la ficha tal como viene', function (): void {
    $marca = Marca::query()->create(['nombre' => 'Marca Ficticia']);
    $modelo = Modelo::query()->create(['marca_id' => $marca->id, 'nombre' => 'Modelo Ficticio']);
    $compania = companiaDePrueba();

    $registrado = app(RegistroCasosMigrados::class)->registrar(filaMigrada(777001, [
        'marcaId' => $marca->id, 'modeloId' => $modelo->id, 'submodelo' => 'Versión de prueba', 'tipoVehiculo' => 'camioneta',
        'numeroMotor' => 'MOT-FICT-1', 'numeroChasis' => 'CHA-FICT-1', 'companiaId' => $compania->id, 'numeroSiniestro' => 'SIN-FICT-9',
    ]), null);

    $caso = Caso::query()->with('vehiculo')->findOrFail($registrado->casoId);

    expect($registrado->creado)->toBeTrue()
        ->and($caso->rp)->toBe(777001)
        ->and($caso->estado)->toBe(CasoEstado::Activo)
        ->and($caso->fecha_alta?->toDateString())->toBe('2024-03-15')
        ->and($caso->estado_pago)->toBe(EstadoPago::SeAdeuda)
        ->and($caso->clasificacion_normativa)->toBe('art_20_bis')
        ->and($caso->compania_id)->toBe($compania->id)
        ->and($caso->numero_siniestro)->toBe('SIN-FICT-9')
        ->and($caso->complicado)->toBeFalse()
        ->and($caso->vehiculo?->dominio)->toBe('ZZ123ZZ')
        ->and($caso->vehiculo?->modelo_id)->toBe($modelo->id)
        ->and($caso->vehiculo?->tipo_vehiculo)->toBe(TipoVehiculo::Camioneta)
        ->and($caso->vehiculo?->numero_chasis)->toBe('CHA-FICT-1')
        ->and(CasoEstadoHistorial::query()->where('caso_id', $caso->id)->pluck('estado_hacia')->all())->toBe([CasoEstado::Activo]);

    $formulario = FormularioBaja::query()->where('caso_id', $caso->id)->sole();
    expect($formulario->tipo)->toBe(TipoFormulario::F04d)
        ->and($formulario->parte)->toBe(ParteFormulario::Vehiculo)
        ->and($formulario->numero_formulario)->toBe('04D-FICT-0001');
});

it('es idempotente por RP: la segunda vez devuelve el mismo caso y no lo toca', function (): void {
    $id = migrar(filaMigrada(777002));

    $otraVez = app(RegistroCasosMigrados::class)->registrar(filaMigrada(777002, ['dominio' => 'ZZ999ZZ', 'complicado' => true]), null);

    expect($otraVez->casoId)->toBe($id)
        ->and($otraVez->creado)->toBeFalse()
        ->and(Caso::query()->where('rp', 777002)->count())->toBe(1)
        ->and(Caso::query()->with('vehiculo')->findOrFail($id)->vehiculo?->dominio)->toBe('ZZ123ZZ')
        ->and(Caso::query()->findOrFail($id)->complicado)->toBeFalse();
});

it('el caso con fecha de histórico queda histórico desde esa fecha', function (): void {
    $caso = Caso::query()->findOrFail(migrar(filaMigrada(777003, ['historicoAt' => '2024-06-30'])));

    expect($caso->estado)->toBe(CasoEstado::Historico)
        ->and($caso->historico_at?->toDateString())->toBe('2024-06-30')
        ->and(CasoEstadoHistorial::query()->where('caso_id', $caso->id)->pluck('estado_hacia')->all())->toBe([CasoEstado::Historico]);
});

it('el caso complicado llega marcado, con un motivo que se entiende', function (): void {
    $caso = Caso::query()->findOrFail(migrar(filaMigrada(777004, ['complicado' => true])));

    expect($caso->complicado)->toBeTrue()
        ->and($caso->complicado_at)->not->toBeNull()
        ->and($caso->complicado_motivo)->toBe('Marcado como complicado en el sistema anterior.')
        ->and($caso->complicado_motivo)->not->toMatch('/\b(E\d|RN|DN|IMP)-/');
});

it('sin fecha de alta, el caso queda dado de alta hoy', function (): void {
    $caso = Caso::query()->findOrFail(migrar(filaMigrada(777005, ['fechaAlta' => null])));

    expect($caso->fecha_alta?->toDateString())->toBe(now('America/Argentina/Buenos_Aires')->toDateString());
});

it('el 08 migrado lleva su variante y no lleva formulario de baja', function (): void {
    $caso = Caso::query()->findOrFail(migrar(filaMigrada(777006, [
        'tipoCaso' => 'formulario_08', 'variante08' => 'pago_diferencia', 'numeroFormulario04d' => null,
    ])));

    expect($caso->variante_08)->toBe(Variante08::PagoDiferencia)
        ->and(FormularioBaja::query()->where('caso_id', $caso->id)->exists())->toBeFalse();
});

it('el número de formulario del 04CAM va al formulario del chasis', function (): void {
    $id = migrar(filaMigrada(777007, ['tipoCaso' => 'baja_04cam']));

    $formulario = FormularioBaja::query()->where('caso_id', $id)->sole();
    expect($formulario->parte)->toBe(ParteFormulario::Chasis)
        ->and($formulario->tipo)->toBe(TipoFormulario::F04);
});

it('rechaza la fila y no deja nada cargado', function (array $datos, string $regla): void {
    expect(fn () => migrar(filaMigrada(777010, $datos)))
        ->toThrow(fn (ReglaDeNegocioException $e) => expect($e->regla)->toBe($regla)
            ->and($e->detalle())->not->toMatch('/\b(E\d|RN|DN|IMP)-/'));

    expect(Caso::query()->where('rp', 777010)->exists())->toBeFalse()
        ->and(app(NumeracionDelRp::class)->siguiente())->toBe(RP_DE_PRUEBA);
})->with([
    '08 sin variante' => [['tipoCaso' => 'formulario_08', 'numeroFormulario04d' => null], 'caso_08_sin_variante'],
    'variante en un caso que no es 08' => [['variante08' => 'recupero_robo'], 'caso_variante_solo_08'],
    '08 con formulario de baja' => [['tipoCaso' => 'formulario_08', 'variante08' => 'recupero_robo'], 'caso_formulario_no_corresponde'],
    'dominio con símbolos' => [['dominio' => 'ZZ#123'], 'dominio_invalido'],
    'dominio demasiado largo' => [['dominio' => 'ZZ123ZZ12345'], 'dominio_invalido'],
    'tipo de caso desconocido' => [['tipoCaso' => 'baja_99'], 'caso_tipo_invalido'],
    'tipo de vehículo desconocido' => [['tipoVehiculo' => 'moto'], 'caso_tipo_vehiculo_invalido'],
    'compañía inexistente' => [['companiaId' => 999999], 'caso_compania_invalida'],
    'marca inexistente' => [['marcaId' => 999999], 'caso_marca_inexistente'],
    'fecha de alta inválida' => [['fechaAlta' => '2024-02-30'], 'caso_fecha_invalida'],
    'dato más largo que la ficha' => [['numeroSiniestro' => str_repeat('9', 41)], 'caso_dato_muy_largo'],
]);

it('rechaza un modelo de otra marca', function (): void {
    $marca = Marca::query()->create(['nombre' => 'Marca Ficticia A']);
    $otra = Marca::query()->create(['nombre' => 'Marca Ficticia B']);
    $modelo = Modelo::query()->create(['marca_id' => $otra->id, 'nombre' => 'Modelo Ficticio']);

    expect(fn () => migrar(filaMigrada(777011, ['marcaId' => $marca->id, 'modeloId' => $modelo->id])))
        ->toThrow(ReglaDeNegocioException::class, 'El modelo no corresponde a la marca elegida.');
});

it('rechaza un número de formulario que ya tiene otro caso', function (): void {
    migrar(filaMigrada(777012));

    expect(fn () => migrar(filaMigrada(777013)))
        ->toThrow(fn (ReglaDeNegocioException $e) => expect($e->regla)->toBe('formulario_repetido'));
});

it('un caso migrado no avisa a nadie: no publica CasoRegistrado', function (): void {
    Event::fake([CasoRegistrado::class]);

    migrar(filaMigrada(777014));

    Event::assertNotDispatched(CasoRegistrado::class);
});

it('un alta nueva después de migrar no choca con el RP migrado', function (): void {
    migrar(filaMigrada(RP_DE_PRUEBA + 4));

    expect(casoDePrueba()->rp)->toBe(RP_DE_PRUEBA + 5);
});

it('migrar un RP más chico que el que sigue no hace retroceder la numeración', function (): void {
    migrar(filaMigrada(777015));

    expect(app(NumeracionDelRp::class)->siguiente())->toBe(RP_DE_PRUEBA)
        ->and(casoDePrueba()->rp)->toBe(RP_DE_PRUEBA);
});
