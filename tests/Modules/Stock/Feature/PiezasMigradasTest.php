<?php

declare(strict_types=1);

use App\Modules\Stock\Application\Actions\HabilitarPiezasAction;
use App\Modules\Stock\Contracts\PiezaMigrada;
use App\Modules\Stock\Contracts\RegistroPiezasMigradas;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\PiezasDelEnte;
use App\Modules\Tramites\Contracts\RegistroTramitesMigrados;
use App\Modules\Tramites\Contracts\TipoVehiculo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Stock\Support\Piezas;

beforeEach(function (): void {
    sembrarBase();
    $this->deposito = ubicacion('Ruta')->id;
    DB::table('ubicaciones_funciones')->insert(['ubicacion_id' => $this->deposito, 'funcion' => 'guarda_autopartes']);
    $this->stock = app(RegistroPiezasMigradas::class);
    $this->catalogoId = Piezas::catalogoId();
});

/** Un vehículo del predio con su ficha mínima: RP inventado y si es auto, camioneta o camión. */
function vehiculoDelPredio(int $casoId, int $rp, string $tipoCaso = 'baja_04d', ?string $tipoVehiculo = 'auto'): void
{
    casoConId($casoId, $rp, tipoCaso: $tipoCaso)->vehiculo()->update(['tipo_vehiculo' => $tipoVehiculo]);
}

function piezaMigrada(int $catalogoId, int $ubicacionId, ?int $casoId = null, ?string $estanteria = null, bool $conDocumentacion = false, ?string $codigo = null): PiezaMigrada
{
    return new PiezaMigrada(
        piezaCatalogoId: $catalogoId,
        ubicacionId: $ubicacionId,
        casoId: $casoId,
        estanteria: $estanteria,
        conDocumentacion: $conDocumentacion,
        codigoInternoLegado: $codigo,
    );
}

it('la pieza queda en la estantería con el nombre de hoy, creada si el depósito no la tenía', function (): void {
    vehiculoDelPredio(1, 99001);

    $primera = $this->stock->registrar(new PiezaMigrada(
        piezaCatalogoId: $this->catalogoId,
        ubicacionId: $this->deposito,
        casoId: 1,
        estanteria: ' B4 ',
        codigoInternoLegado: 'ZZ-0001',
        codigoInternoAutoLegado: 'AUTO-0001',
        numeroGrabado: 'GRABADO-FICTICIO-1',
    ), null);
    $segunda = $this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, 1, 'B4'), null);

    $pieza = Pieza::query()->findOrFail($primera);
    expect(Estanteria::query()->where('ubicacion_id', $this->deposito)->pluck('nombre')->all())->toBe(['B4'])
        ->and(Pieza::query()->findOrFail($segunda)->estanteria_id)->toBe($pieza->estanteria_id)
        ->and($pieza->situacion)->toBe(SituacionPieza::EnEstanteria)
        ->and($pieza->confirmacion)->toBe(ConfirmacionPieza::Confirmada)
        ->and($pieza->estado_comercial)->toBe(EstadoComercialPieza::Disponible)
        ->and($pieza->origen)->toBe(OrigenPieza::Migracion)
        ->and($pieza->rp)->toBe(99001)
        ->and($pieza->codigo_interno_legado)->toBe('ZZ-0001')
        ->and($pieza->codigo_interno_auto_legado)->toBe('AUTO-0001')
        ->and($pieza->numero_grabado)->toBe('GRABADO-FICTICIO-1')
        ->and($pieza->historial()->sole()->motivo)->toBe('Cargada del stock del sistema anterior');
});

it('usa la estantería que el depósito ya tiene con ese nombre', function (): void {
    vehiculoDelPredio(1, 99001);
    $existente = Estanteria::query()->create(['ubicacion_id' => $this->deposito, 'nombre' => 'Fondo', 'tipo' => 'estanteria', 'activo' => true]);

    $pieza = $this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, 1, 'Fondo'), null);

    expect(Pieza::query()->findOrFail($pieza)->estanteria_id)->toBe($existente->id)
        ->and(Estanteria::query()->count())->toBe(1);
});

it('sin estantería queda desarmada en el depósito, fuera del vehículo y sin lugar cargado', function (): void {
    vehiculoDelPredio(1, 99001);

    $pieza = Pieza::query()->findOrFail($this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, 1), null));

    expect($pieza->situacion)->toBe(SituacionPieza::Desarmada)
        ->and($pieza->estanteria_id)->toBeNull()
        ->and($pieza->ubicacion_id)->toBe($this->deposito);
});

it('una ubicación que no guarda autopartes no recibe piezas', function (): void {
    vehiculoDelPredio(1, 99001);

    expect(reglaViolada(fn () => $this->stock->registrar(piezaMigrada($this->catalogoId, ubicacion('Centro')->id, 1, 'B4'), null)))->toBe('no_es_deposito')
        ->and(reglaViolada(fn () => $this->stock->registrar(piezaMigrada($this->catalogoId, ubicacion('Centro')->id, 1), null)))->toBe('no_es_deposito')
        ->and(Pieza::query()->count())->toBe(0)
        ->and(Estanteria::query()->count())->toBe(0);
});

it('la pieza legada sin caso exige su código interno', function (): void {
    expect(reglaViolada(fn () => $this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito), null)))->toBe('pieza_legada_sin_codigo')
        ->and(reglaViolada(fn () => $this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, codigo: '   '), null)))->toBe('pieza_legada_sin_codigo');

    $pieza = Pieza::query()->findOrFail($this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, codigo: 'ZZ-0002'), null));

    expect($pieza->caso_id)->toBeNull()
        ->and($pieza->rp)->toBeNull()
        ->and($pieza->identificacionSinOblea())->toBe('Código ZZ-0002');
});

it('una pieza de un vehículo que no está cargado no entra', function (): void {
    expect(reglaViolada(fn () => $this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, 4242), null)))->toBe('caso_inexistente');
});

it('una pieza que no está en el catálogo no entra', function (): void {
    vehiculoDelPredio(1, 99001);

    expect(reglaViolada(fn () => $this->stock->registrar(piezaMigrada(987654, $this->deposito, 1), null)))->toBe('pieza_catalogo_inexistente');
});

it('un dato más largo de lo que se guarda se rechaza en lugar de cortarse', function (): void {
    vehiculoDelPredio(1, 99001);

    expect(reglaViolada(fn () => $this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, 1, str_repeat('E', 41)), null)))->toBe('dato_demasiado_largo')
        ->and(reglaViolada(fn () => $this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, codigo: str_repeat('9', 21)), null)))->toBe('dato_demasiado_largo');
});

it('con documentación nace habilitada si el trámite de su caso ya terminó, y autorizada si todavía no', function (): void {
    $tramites = app(RegistroTramitesMigrados::class);
    vehiculoDelPredio(1, 99001);
    vehiculoDelPredio(2, 99002);
    $tramites->registrar(1, 'baja_04d', RegistroTramitesMigrados::FINALIZADO, '2026-11-02', null);
    $tramites->registrar(2, 'baja_04d', RegistroTramitesMigrados::ENVIADO, null, null);

    $terminado = Pieza::query()->findOrFail($this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, 1, conDocumentacion: true), null));
    $enCurso = Pieza::query()->findOrFail($this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, 2, conDocumentacion: true), null));
    $sinDocumentacion = Pieza::query()->findOrFail($this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, 2), null));

    expect($terminado->habilitacion)->toBe(HabilitacionPieza::Habilitada)
        ->and($enCurso->habilitacion)->toBe(HabilitacionPieza::Autorizada)
        ->and($sinDocumentacion->habilitacion)->toBe(HabilitacionPieza::NoAplica);

    // Cuando el ente finaliza el trámite en curso, la pieza autorizada queda habilitada como cualquier otra.
    app(HabilitarPiezasAction::class)->execute(2, null);
    expect($enCurso->refresh()->habilitacion)->toBe(HabilitacionPieza::Habilitada);
});

it('la pieza legada con documentación nace habilitada: no tiene un trámite propio que esperar', function (): void {
    $pieza = Pieza::query()->findOrFail($this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, conDocumentacion: true, codigo: 'ZZ-0003'), null));

    expect($pieza->habilitacion)->toBe(HabilitacionPieza::Habilitada);
});

it('no avisa a nadie al cargar el stock ni las sugeridas', function (): void {
    vehiculoDelPredio(1, 99001);
    vehiculoDelPredio(2, 99002);

    $this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, 1, 'B4'), null);
    $this->stock->cargarSugeridas(2, null);

    expect(DB::table('avisos')->count())->toBe(0);
});

it('carga como sugeridas las piezas que el catálogo le propone al vehículo, como en la recepción', function (): void {
    vehiculoDelPredio(1, 99001);
    $esperadas = app(CatalogoPiezas::class)->paraTipoVehiculo(TipoVehiculo::Auto);

    $cargadas = $this->stock->cargarSugeridas(1, null);

    $piezas = Pieza::query()->where('caso_id', 1)->get();
    $oficial = collect($esperadas)->firstWhere('origen', 'oficial');
    expect($cargadas)->toBe(count($esperadas))->toBeGreaterThan(0)
        ->and($piezas)->toHaveCount(count($esperadas))
        ->and($piezas->every(fn (Pieza $p): bool => $p->confirmacion === ConfirmacionPieza::Sugerida && $p->situacion === SituacionPieza::Puesta
            && $p->origen === OrigenPieza::Migracion && $p->recepcion_uuid === null && $p->rp === 99001))->toBeTrue()
        ->and($piezas->firstWhere('pieza_catalogo_id', $oficial->id)->habilitacion)->toBe(HabilitacionPieza::Pendiente);
});

it('si administración pidió piezas para el caso, carga esas', function (): void {
    vehiculoDelPredio(1, 99001);
    $recuperable = PiezaCatalogo::factory()->create();
    $sinDocumentacion = PiezaCatalogo::factory()->create();
    pedirPieza(1, $recuperable->uuid);
    pedirPieza(1, $sinDocumentacion->uuid, recuperable: false);

    expect($this->stock->cargarSugeridas(1, null))->toBe(2)
        ->and(Pieza::query()->where('caso_id', 1)->pluck('con_documentacion', 'pieza_catalogo_id')->all())
        ->toEqual([$recuperable->id => true, $sinDocumentacion->id => false]);
});

it('cargar las sugeridas dos veces no duplica', function (): void {
    vehiculoDelPredio(1, 99001);

    $primera = $this->stock->cargarSugeridas(1, null);

    expect($this->stock->cargarSugeridas(1, null))->toBe(0)
        ->and(Pieza::query()->where('caso_id', 1)->count())->toBe($primera);
});

it('un vehículo que ya tiene su stock cargado no recibe sugeridas', function (): void {
    vehiculoDelPredio(1, 99001);
    $this->stock->registrar(piezaMigrada($this->catalogoId, $this->deposito, 1, 'B4'), null);

    expect($this->stock->cargarSugeridas(1, null))->toBe(0)
        ->and(Pieza::query()->where('caso_id', 1)->count())->toBe(1);
});

it('las del ente que llegaron antes que el vehículo no cuentan como stock cargado, y no se repiten', function (): void {
    vehiculoDelPredio(1, 99001);
    $capot = PiezaCatalogo::factory()->create();
    $puerta = PiezaCatalogo::factory()->create();
    pedirPieza(1, $capot->uuid);
    pedirPieza(1, $puerta->uuid);
    app(PiezasDelEnte::class)->autorizar(1, $capot->id, null, false, null);

    expect($this->stock->cargarSugeridas(1, null))->toBe(1)
        ->and(Pieza::query()->where('caso_id', 1)->where('pieza_catalogo_id', $capot->id)->count())->toBe(1);
});

it('el 08 se vende entero: no carga piezas', function (): void {
    vehiculoDelPredio(1, 99001, tipoCaso: 'formulario_08', tipoVehiculo: null);

    expect($this->stock->cargarSugeridas(1, null))->toBe(0)
        ->and(Pieza::query()->count())->toBe(0);
});

it('sin saber si es auto, camioneta o camión no se pueden proponer sus piezas', function (): void {
    vehiculoDelPredio(1, 99001, tipoVehiculo: null);

    expect(reglaViolada(fn () => $this->stock->cargarSugeridas(1, null)))->toBe('falta_tipo_vehiculo')
        ->and(reglaViolada(fn () => $this->stock->cargarSugeridas(4242, null)))->toBe('caso_inexistente');
});

it('en un 04C las piezas propuestas salen sin documentación por su origen', function (): void {
    vehiculoDelPredio(1, 99001, tipoCaso: 'baja_04c');

    $this->stock->cargarSugeridas(1, null);

    expect(Pieza::query()->where('caso_id', 1)->where('con_documentacion', true)->count())->toBe(0)
        ->and(Pieza::query()->where('caso_id', 1)->count())->toBeGreaterThan(0);
});
