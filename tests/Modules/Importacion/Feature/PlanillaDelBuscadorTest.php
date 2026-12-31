<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Importacion\Application\Actions\ApplyImportacionAction;
use App\Modules\Importacion\Application\Actions\PrepareImportacionAction;
use App\Modules\Importacion\Application\Data\ImportarArchivoData;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Models\Importacion;
use App\Modules\Importacion\Domain\Models\ImportacionFila;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Modules\Importacion\Support\Planillas;
use Tests\Modules\Stock\Support\Piezas;

/*
| E2-IMP-01 · La planilla del buscador (§10, §11 Entrega 2, H-SIS-16) de punta a punta, con Stock real. La planilla
| es inventada, con las columnas del supuesto de arranque (dudas DN-104): el archivo de Aval todavía no llegó.
*/

beforeEach(function (): void {
    sembrarBase();
    $this->quien = User::factory()->create();
    $this->capot = PiezaCatalogo::factory()->create(['descripcion' => 'CAPOT FICTICIO'])->id;
    $this->cubierta = PiezaCatalogo::factory()->create(['descripcion' => 'CUBIERTA FICTICIA'])->id;
    $this->puesta = fn (int $casoId, int $catalogoId, ConfirmacionPieza $confirmacion = ConfirmacionPieza::Sugerida): Pieza => Piezas::nueva(casoId: $casoId, rp: 950000 + $casoId, catalogoId: $catalogoId, confirmacion: $confirmacion);
});

afterEach(fn () => Planillas::limpiar());

/** @param  list<list<string>>  $filas */
function cargarPlanillaDelBuscador(array $filas): Importacion
{
    $importacion = app(PrepareImportacionAction::class)->execute(
        new ImportarArchivoData(TipoImportacion::PlanillaBuscador, Planillas::csv($filas), 'buscador.csv', null, null, null),
        test()->quien->id,
    );

    return app(ApplyImportacionAction::class)->execute($importacion->uuid, test()->quien->id);
}

/** @return list<string> */
function codigosDelRenglon(Importacion $importacion, int $numero, string $columna = 'errores'): array
{
    return array_column(ImportacionFila::query()->where(['importacion_id' => $importacion->id, 'numero_fila' => $numero])->sole()->{$columna} ?? [], 'codigo');
}

it('la planilla del buscador confirma las piezas sugeridas que siguen puestas y descarta las que no están, con quién y cuándo', function (): void {
    $capot = ($this->puesta)(1, $this->capot);
    $cubierta = ($this->puesta)(1, $this->cubierta);

    $corrida = cargarPlanillaDelBuscador([
        ['RP', 'Pieza', 'Está', 'Conservación', 'Observación'],
        ['950001', 'Capot ficticio', 'Sí', 'Bueno', 'Un raspón'],
        ['950001', 'Cubierta ficticia', 'No', '', 'Se la llevaron'],
    ]);

    expect([$corrida->filas_ok, $corrida->filas_error])->toBe([2, 0])
        ->and($capot->refresh())->confirmacion->toBe(ConfirmacionPieza::Confirmada)->estado_conservacion->value->toBe('bueno')
        ->observacion->toBe('Un raspón')->confirmada_por->toBe($this->quien->id)->confirmada_at->not->toBeNull()
        ->and($cubierta->refresh())->confirmacion->toBe(ConfirmacionPieza::Descartada)->estado_conservacion->toBeNull()
        ->and(PiezaHistorial::query()->where(['pieza_id' => $capot->id, 'maquina' => 'confirmacion', 'hacia' => 'confirmada',
            'referencia_tipo' => 'planilla_buscador', 'referencia_id' => (string) $corrida->id, 'created_by' => $this->quien->id])->count())->toBe(1);
});

it('con cantidad, quedan confirmadas esas y descartadas las demás: dos cubiertas y no cinco', function (): void {
    $cubiertas = array_map(fn (): Pieza => ($this->puesta)(2, $this->cubierta), range(1, 5));

    $corrida = cargarPlanillaDelBuscador([['RP', 'Pieza', 'Cantidad'], ['950002', 'Cubierta ficticia', '2']]);

    $estados = array_map(fn (Pieza $p): string => $p->refresh()->confirmacion->value, $cubiertas);
    expect($corrida->filas_ok)->toBe(1)
        ->and($estados)->toBe(['confirmada', 'confirmada', 'descartada', 'descartada', 'descartada']);
});

it('la misma planilla subida de nuevo, o sus renglones en otro archivo, no cambian nada', function (): void {
    $capot = ($this->puesta)(3, $this->capot);
    array_map(fn (): Pieza => ($this->puesta)(3, $this->cubierta), range(1, 3));
    $planilla = [['RP', 'Pieza', 'Está', 'Cantidad'], ['950003', 'Capot ficticio', 'Sí', ''], ['950003', 'Cubierta ficticia', 'Sí', '1']];

    $primera = cargarPlanillaDelBuscador($planilla);
    $foto = fn (): array => DB::table('piezas')->where('caso_id', 3)->orderBy('id')->pluck('confirmacion', 'id')->all();
    $antes = $foto();
    $confirmaciones = fn (): int => PiezaHistorial::query()->where('maquina', 'confirmacion')->where('referencia_tipo', 'planilla_buscador')->count();
    $historia = $confirmaciones();
    $repetida = cargarPlanillaDelBuscador($planilla);
    ($this->puesta)(4, $this->capot);
    $otroArchivo = cargarPlanillaDelBuscador([...$planilla, ['950004', 'Capot ficticio', 'Sí', '']]);

    expect($repetida->id)->toBe($primera->id)
        ->and($otroArchivo->id)->not->toBe($primera->id)
        ->and($otroArchivo->filas_ok)->toBe(3)
        ->and($foto())->toBe($antes)
        ->and($historia)->toBe(4)
        ->and($confirmaciones())->toBe($historia + 1)
        ->and($capot->refresh()->confirmada_at?->toIso8601String())->toBe($capot->confirmada_at?->toIso8601String())
        ->and(codigosDelRenglon($otroArchivo, 2, 'avisos'))->toBe([]);
});

it('lo que una persona ya revisó en el sistema no se pisa con la planilla: queda avisado', function (): void {
    $confirmada = ($this->puesta)(5, $this->capot, ConfirmacionPieza::Confirmada);
    $descartada = ($this->puesta)(5, $this->cubierta, ConfirmacionPieza::Descartada);

    $corrida = cargarPlanillaDelBuscador([['RP', 'Pieza', 'Está'], ['950005', 'Capot ficticio', 'No'], ['950005', 'Cubierta ficticia', 'Sí']]);

    expect($corrida->filas_ok)->toBe(2)->and($corrida->filas_con_aviso)->toBe(2)
        ->and(codigosDelRenglon($corrida, 2, 'avisos'))->toBe(['ya_revisada'])
        ->and($confirmada->refresh()->confirmacion)->toBe(ConfirmacionPieza::Confirmada)
        ->and($descartada->refresh()->confirmacion)->toBe(ConfirmacionPieza::Descartada);
});

it('un RP que no está cargado, una pieza que no es del catálogo o que el vehículo no tiene se rechazan sin cortar las demás', function (): void {
    $capot = ($this->puesta)(6, $this->capot);

    $corrida = cargarPlanillaDelBuscador([
        ['RP', 'Pieza'],
        ['959999', 'Capot ficticio'],
        ['950006', 'Pieza que nadie conoce'],
        ['950006', 'Cubierta ficticia'],
        ['950006', 'Capot ficticio'],
    ]);

    expect([$corrida->filas_ok, $corrida->filas_error])->toBe([1, 3])
        ->and(codigosDelRenglon($corrida, 2))->toBe(['caso_inexistente'])
        ->and(codigosDelRenglon($corrida, 3))->toBe(['pieza_sin_equivalencia'])
        ->and(codigosDelRenglon($corrida, 4))->toBe(['pieza_no_cargada'])
        ->and($capot->refresh()->confirmacion)->toBe(ConfirmacionPieza::Confirmada)
        ->and(Pieza::query()->where('caso_id', 6)->count())->toBe(1);
});

it('la misma pieza del mismo vehículo en dos renglones no se carga: lo decide el cliente', function (): void {
    $capot = ($this->puesta)(7, $this->capot);

    $corrida = cargarPlanillaDelBuscador([['RP', 'Pieza', 'Está'], ['950007', 'Capot ficticio', 'Sí'], ['950007', 'CAPOT FICTICIO', 'No']]);

    expect($corrida->filas_error)->toBe(2)
        ->and(codigosDelRenglon($corrida, 2))->toBe(['duplicada_rp_y_pieza'])
        ->and($capot->refresh()->confirmacion)->toBe(ConfirmacionPieza::Sugerida);
});

it('si la planilla dice más unidades de las que el vehículo tiene cargadas, confirma las que hay y avisa; el dominio distinto también', function (): void {
    casoConId(8, 950008, dominio: 'ZZ908ZZ');
    $cubierta = ($this->puesta)(8, $this->cubierta);

    $corrida = cargarPlanillaDelBuscador([['RP', 'Pieza', 'Cantidad', 'Dominio'], ['950008', 'Cubierta ficticia', '4', 'ZZ000ZZ']]);

    expect(codigosDelRenglon($corrida, 2, 'avisos'))->toBe(['piezas_sin_cargar', 'dominio_distinto'])
        ->and($cubierta->refresh()->confirmacion)->toBe(ConfirmacionPieza::Confirmada)
        ->and(Pieza::query()->where('caso_id', 8)->count())->toBe(1);
});

it('la pieza que ya salió del vehículo no la toca la planilla', function (): void {
    $estante = Tests\Modules\Stock\Support\Deposito::en('Ruta', 'D-7');
    $enEstante = Piezas::nueva(casoId: 9, rp: 950009, catalogoId: $this->capot, estanteriaId: $estante->id);

    $corrida = cargarPlanillaDelBuscador([['RP', 'Pieza', 'Está'], ['950009', 'Capot ficticio', 'No']]);

    expect(codigosDelRenglon($corrida, 2))->toBe(['pieza_no_cargada'])
        ->and($enEstante->refresh()->confirmacion)->toBe(ConfirmacionPieza::Sugerida);
});

it('se sube con la herramienta de importación: vista previa, confirmar e informe de rechazos', function (): void {
    Storage::fake('local');
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $capot = ($this->puesta)(10, $this->capot);
    actingAsRolInicial('Administrador');

    $tipos = collect($this->getJson('/api/v1/importacion/tipos')->assertOk()->json('data'))->keyBy('tipo');
    $subida = $this->post('/api/v1/importacion/corridas', [
        'tipo' => 'planilla_buscador',
        'archivo' => archivoSubido('buscador.csv', "RP;Pieza;Está\n950010;Capot ficticio;Sí\n;Capot ficticio;Sí\n950010;Pieza que nadie conoce;Sí\n"),
    ], ['Accept' => 'application/json'])->assertCreated();
    $uuid = $subida->json('data.uuid');

    expect($tipos['planilla_buscador'])->toMatchArray(['nombre' => 'Planilla del buscador', 'lugar' => null, 'admite_desde' => false])
        ->and(array_column($tipos['planilla_buscador']['columnas'], 'obligatoria', 'nombre'))->toMatchArray(['rp' => true, 'pieza' => true, 'esta' => false, 'cantidad' => false])
        ->and($subida->json('data.filas'))->toMatchArray(['total' => 3, 'validas' => 2, 'rechazadas' => 1])
        ->and($capot->refresh()->confirmacion)->toBe(ConfirmacionPieza::Sugerida);

    $this->postJson("/api/v1/importacion/corridas/{$uuid}/aplicar")->assertOk()->assertJsonPath('data.estado', 'aplicada');
    $csv = $this->get("/api/v1/importacion/corridas/{$uuid}/rechazos")->assertOk()->streamedContent();

    expect($capot->refresh()->confirmacion)->toBe(ConfirmacionPieza::Confirmada)
        ->and($csv)->toContain('falta_rp')->and($csv)->toContain('pieza_sin_equivalencia');
});

it('la planilla del buscador la carga quien tiene el permiso de importar: el buscador y el depósito no', function (string $rol): void {
    Storage::fake('local');
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $capot = ($this->puesta)(11, $this->capot);
    actingAsRolInicial($rol);

    $this->post('/api/v1/importacion/corridas', [
        'tipo' => 'planilla_buscador', 'archivo' => archivoSubido('buscador.csv', "RP;Pieza\n950011;Capot ficticio\n"),
    ], ['Accept' => 'application/json'])->assertForbidden();

    expect(Importacion::query()->count())->toBe(0)->and($capot->refresh()->confirmacion)->toBe(ConfirmacionPieza::Sugerida);
})->with(['Buscador', 'Depósito y logística', 'Supervisión y dirección']);

it('la persona designada la carga con el ajuste puntual del permiso de importar', function (): void {
    Storage::fake('local');
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    ($this->puesta)(12, $this->capot);
    actingAsWithPermissions(['importacion.ejecutar']);

    $this->post('/api/v1/importacion/corridas', [
        'tipo' => 'planilla_buscador', 'archivo' => archivoSubido('buscador.csv', "RP;Pieza\n950012;Capot ficticio\n"),
    ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.se_puede_confirmar', true);
});
