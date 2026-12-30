<?php

declare(strict_types=1);

use App\Modules\Importacion\Domain\Models\Importacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
| La herramienta de importación por la API (§10, H-SIS-15, E1-IMP-06 crit. 1): subir el Excel, ver la vista previa y
| confirmar, con `importacion.ejecutar`. También la carga diaria de ventas (E1-IMP-07) y el día del cambio (E1-IMP-08).
*/

beforeEach(function (): void {
    sembrarBase();
    Storage::fake('local');
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
});

function planillaDeCasos(string ...$filas): string
{
    return "Alta 04d;Fecha;IPV;Dominio\n".implode("\n", $filas)."\n";
}

it('quien no tiene el permiso no ve ni usa la herramienta', function (string $metodo, string $ruta): void {
    actingAsRolInicial('Administración');

    $this->json($metodo, '/api/v1/importacion/'.str_replace('{uuid}', (string) Str::uuid(), $ruta))->assertForbidden();
})->with([
    ['GET', 'tipos'], ['GET', 'corridas'], ['POST', 'corridas'], ['GET', 'corridas/{uuid}'], ['GET', 'corridas/{uuid}/filas'],
    ['POST', 'corridas/{uuid}/aplicar'], ['GET', 'corridas/{uuid}/rechazos'], ['GET', 'ventas-pendientes'],
    ['POST', 'ventas-pendientes/{uuid}/resolver'], ['GET', 'rp'], ['PUT', 'rp'],
]);

it('sin sesión no responde nada', function (): void {
    $this->getJson('/api/v1/importacion/tipos')->assertUnauthorized();
});

it('subir el Excel deja la vista previa con cada fila y no carga nada hasta confirmar', function (): void {
    actingAsWithPermissions(['importacion.ejecutar']);

    $subida = $this->post('/api/v1/importacion/corridas', [
        'tipo' => 'cero4d_casos',
        'archivo' => archivoSubido('casos.csv', planillaDeCasos('93001;01/02/2024;Sí;ZZ301ZZ', ';01/02/2024;Sí;ZZ302ZZ', '93003;01/02/2018;Sí;ZZ303ZZ')),
        'desde' => '2020-01-01',
    ], ['Accept' => 'application/json'])->assertCreated();
    $uuid = $subida->json('data.uuid');

    expect($subida->json('data.filas'))->toBe(['total' => 3, 'validas' => 1, 'rechazadas' => 1, 'salteadas' => 1, 'con_aviso' => 0])
        ->and($subida->json('data.rechazos_por_motivo'))->toBe(['falta_rp' => 1])
        ->and($subida->json('data.se_puede_confirmar'))->toBeTrue()
        ->and(DB::table('casos')->where('rp', 93001)->exists())->toBeFalse()
        ->and(Importacion::query()->where('uuid', $uuid)->value('archivo_id'))->not->toBeNull();

    $this->getJson("/api/v1/importacion/corridas/{$uuid}/filas?estado=error")->assertOk()
        ->assertJsonPath('data.0.numero', 3)
        ->assertJsonPath('data.0.errores.0.codigo', 'falta_rp');

    $this->postJson("/api/v1/importacion/corridas/{$uuid}/aplicar")->assertOk()
        ->assertJsonPath('data.estado', 'aplicada')
        ->assertJsonPath('data.filas.validas', 1);

    expect(DB::table('casos')->where('rp', 93001)->exists())->toBeTrue()
        ->and(DB::table('casos')->where('rp', 93003)->exists())->toBeFalse();
    $this->getJson('/api/v1/importacion/corridas')->assertOk()->assertJsonPath('data.0.uuid', $uuid);
});

it('el informe de errores se descarga con las filas rechazadas y su motivo', function (): void {
    actingAsWithPermissions(['importacion.ejecutar']);
    $uuid = $this->post('/api/v1/importacion/corridas', [
        'tipo' => 'cero4d_casos', 'archivo' => archivoSubido('casos.csv', planillaDeCasos(';;Sí;ZZ311ZZ')),
    ], ['Accept' => 'application/json'])->json('data.uuid');

    $csv = $this->get("/api/v1/importacion/corridas/{$uuid}/rechazos")->assertOk()->streamedContent();

    expect($csv)->toContain('falta_rp')->and($csv)->toContain('ZZ311ZZ');
});

it('una planilla sin sus columnas obligatorias se rechaza con su regla y no queda registrada', function (): void {
    actingAsWithPermissions(['importacion.ejecutar']);

    $this->post('/api/v1/importacion/corridas', [
        'tipo' => 'cero4d_casos', 'archivo' => archivoSubido('casos.csv', "Dominio\nZZ321ZZ\n"),
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonPath('errors.regla', 'columnas_faltantes');

    expect(Importacion::query()->count())->toBe(0);
});

it('la planilla de posiciones no se sube sin elegir el predio', function (): void {
    actingAsWithPermissions(['importacion.ejecutar']);

    $this->post('/api/v1/importacion/corridas', [
        'tipo' => 'posiciones_sector', 'archivo' => archivoSubido('posiciones.csv', "RP;Zona;Sector\n1;A;1\n"),
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonPath('errors.regla', 'ubicacion_requerida');
});

it('los tipos dicen qué columnas esperan y qué lugar hay que elegir', function (): void {
    actingAsWithPermissions(['importacion.ejecutar']);

    $tipos = collect($this->getJson('/api/v1/importacion/tipos')->assertOk()->json('data'))->keyBy('tipo');

    expect($tipos['posiciones_sector']['lugar'])->toBe('predio')
        ->and(collect($tipos['posiciones_sector']['lugares'])->pluck('nombre'))->toContain('La Loma')
        ->and($tipos['cero4d_stock']['lugar'])->toBe('deposito')
        ->and($tipos['cero4d_casos']['admite_desde'])->toBeTrue()
        ->and($tipos['cero4d_companias']['lugar'])->toBeNull();
});

it('el día del cambio fija desde qué número sigue el RP y queda en la actividad', function (): void {
    $sistema = actingAsWithPermissions(['importacion.ejecutar']);
    $estado = $this->getJson('/api/v1/importacion/rp')->assertOk()->json('data');
    $nuevo = $estado['siguiente'] + 500;

    $this->putJson('/api/v1/importacion/rp', ['siguiente' => $nuevo])->assertOk()->assertJsonPath('data.siguiente', $nuevo);

    $actividad = DB::table('registro_actividad')->where('accion', 'importacion.rp_continuado')->sole();
    expect($actividad->user_id)->toBe($sistema->id)
        ->and(json_decode((string) $actividad->detalle, true))->toMatchArray(['antes' => $estado['siguiente'], 'despues' => $nuevo]);
});

it('el RP no puede seguir desde un número ya usado: no se renumera ni se reutiliza', function (): void {
    actingAsWithPermissions(['importacion.ejecutar']);
    $this->post('/api/v1/importacion/corridas', ['tipo' => 'cero4d_casos', 'archivo' => archivoSubido('c.csv', planillaDeCasos('93501;;Sí;ZZ351ZZ'))], ['Accept' => 'application/json']);
    $this->postJson('/api/v1/importacion/corridas/'.Importacion::query()->value('uuid').'/aplicar')->assertOk();
    $antes = $this->getJson('/api/v1/importacion/rp')->json('data.siguiente');

    $this->putJson('/api/v1/importacion/rp', ['siguiente' => 93501])->assertUnprocessable()->assertJsonPath('errors.regla', 'rp_ya_usado');

    expect($this->getJson('/api/v1/importacion/rp')->json('data.siguiente'))->toBe($antes)
        ->and(DB::table('registro_actividad')->where('accion', 'importacion.rp_continuado')->exists())->toBeFalse();
});

it('una venta pendiente que no existe responde igual que cualquier recurso inexistente', function (): void {
    actingAsWithPermissions(['importacion.ejecutar']);

    $this->postJson('/api/v1/importacion/ventas-pendientes/'.Str::uuid().'/resolver', ['descartar' => true])->assertNotFound();
    $this->getJson('/api/v1/importacion/corridas/'.Str::uuid())->assertNotFound();
});
