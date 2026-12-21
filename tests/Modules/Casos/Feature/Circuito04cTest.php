<?php

declare(strict_types=1);

use App\Modules\Casos\Application\Actions\RegisterCasoAction;
use App\Modules\Casos\Application\Data\FormularioData;
use App\Modules\Casos\Contracts\DocumentoDelMotor;
use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Contracts\PiezasPedidasDelCaso;
use App\Modules\Casos\Domain\Enums\ParteFormulario;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
| 04C y 04CAM (§6.1, §6.4): el circuito es el del caso, sin documentación por su origen salvo el motor del 04CAM.
*/

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
});

function caso04DePrueba(TipoCaso $tipo): Caso
{
    $formularios = array_map(
        static fn (ParteFormulario $parte): FormularioData => new FormularioData($parte, "FORM-E2E-{$parte->value}", null, null, null, null),
        $tipo->partesDeFormulario(),
    );
    $piezas = DB::table('piezas_catalogo')->whereIn('codigo_oficial', ['0190', '0300'])->pluck('uuid')->all();

    return app(RegisterCasoAction::class)->execute(
        fichaDePrueba($tipo, piezas: array_map(static fn (string $uuid): PiezaPedidaData => new PiezaPedidaData($uuid, true), $piezas), formularios: $formularios),
        actorDePrueba(),
    );
}

it('en el 04CAM el motor entra al stock al cargar el caso, con su propia documentación', function (): void {
    $caso = caso04DePrueba(TipoCaso::Baja04cam);
    $motor = Pieza::query()->where('caso_id', $caso->id)->sole();

    expect($motor->origen)->toBe(OrigenPieza::Motor04cam)
        ->and($motor->con_documentacion)->toBeTrue()
        ->and($motor->rp)->toBe(RP_DE_PRUEBA)
        ->and($motor->habilitacion)->toBe(HabilitacionPieza::Habilitada)
        ->and(app(DocumentoDelMotor::class)->numeroDe($caso->id))->toBe('FORM-E2E-motor');
});

it('al subir el formulario del motor queda atado a esa misma pieza', function (): void {
    $caso = caso04DePrueba(TipoCaso::Baja04cam);
    actingAsRolInicial('Administración');

    foreach (['primero', 'corregido'] as $version) {
        $this->post("/api/v1/casos/{$caso->uuid}/documentos", [
            'tipo' => 'formulario_motor', 'archivo' => archivoSubido('motor.pdf', "%PDF-1.4\n%{$version}"),
        ], ['Accept' => 'application/json'])->assertSuccessful();
    }

    expect(Pieza::query()->where('caso_id', $caso->id)->sole()->documento_caso_id)->toBe(app(DocumentoDelMotor::class)->escaneadoDe($caso->id))->not->toBeNull();
});

it('las demás piezas de un 04C o un 04CAM quedan sin documentación, aunque se pidan como recuperables', function (TipoCaso $tipo, int $sinDocumentacion, int $total): void {
    $caso = caso04DePrueba($tipo);
    expect(array_column(app(PiezasPedidasDelCaso::class)->de($caso->id), 'recuperable'))->toBe([false, false]);

    event(new VehiculoRecibido($caso->id, (string) Str::uuid(), false, null));

    expect(Pieza::query()->where('caso_id', $caso->id)->count())->toBe($total)
        ->and(Pieza::query()->where(['caso_id' => $caso->id, 'con_documentacion' => false, 'rp' => RP_DE_PRUEBA])->count())->toBe($sinDocumentacion);
})->with(['04C' => [TipoCaso::Baja04c, 2, 2], '04CAM' => [TipoCaso::Baja04cam, 2, 3]]);

it('ningún otro tipo de caso carga el motor al darse de alta', function (TipoCaso $tipo): void {
    caso04DePrueba($tipo);
    expect(Pieza::query()->count())->toBe(0);
})->with([TipoCaso::Baja04d, TipoCaso::Ipv, TipoCaso::Baja04c]);

it('el formulario del motor solo lo lleva el 04CAM', function (): void {
    actingAsRolInicial('Administración');
    $caso = casoDePrueba(TipoCaso::Baja04c);

    $this->post("/api/v1/casos/{$caso->uuid}/documentos", [
        'tipo' => 'formulario_motor', 'archivo' => archivoSubido('motor.pdf', "%PDF-1.4\n%x"),
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonPath('errors.regla', 'documento_no_corresponde');
});
