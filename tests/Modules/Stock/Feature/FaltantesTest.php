<?php

declare(strict_types=1);

use App\Modules\Stock\Domain\Enums\EstadoFaltante;
use App\Modules\Stock\Domain\Enums\OrigenFaltante;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\AjusteStock;
use App\Modules\Stock\Domain\Models\Faltante;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Stock\Events\FaltanteRegistrado;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Modules\Stock\Support\Deposito;
use Tests\Modules\Stock\Support\ProcesadorDePrueba;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Storage::fake('local');
    app()->instance(ProcesadorFotos::class, new ProcesadorDePrueba);
    $this->ruta = ubicacion('Ruta');
    $this->estante = Deposito::en('Ruta', 'D-3');
    $this->otroEstante = Deposito::en('Ruta', 'D-9');
    $this->pieza = Deposito::piezaEn($this->estante, 81, 97001);
    $this->registrar = fn (array $datos = [], ?Pieza $pieza = null) => $this->post('/api/v1/stock/faltantes', [
        'uuid' => (string) Str::uuid7(), 'pieza' => ($pieza ?? $this->pieza)->uuid, 'motivo' => 'No está en ese estante', ...$datos,
    ], ['Accept' => 'application/json']);
    $this->foto = fn () => archivoSubido('faltante.jpg', "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00estante vacio\xFF\xD9");
    $this->faltante = function (?Pieza $pieza = null): Faltante {
        actingAsRolInicial('Buscador');

        return Faltante::query()->where('uuid', ($this->registrar)([], $pieza)->assertCreated()->json('data.uuid'))->sole();
    };
    $this->resolver = fn (Faltante $f, array $datos) => $this->postJson("/api/v1/stock/faltantes/{$f->uuid}/resolucion", $datos);
});

it('quien busca la pieza y no la encuentra lo registra con su motivo y la foto, y queda dónde decía el sistema que estaba y quién lo cargó', function (): void {
    $buscador = actingAsRolInicial('Buscador');
    Event::fake([FaltanteRegistrado::class]);

    $uuid = ($this->registrar)(['foto' => ($this->foto)()])->assertCreated()->assertJsonPath('data.estado', 'abierto')
        ->assertJsonPath('data.el_sistema_decia', 'Ruta · D-3')->assertJsonPath('data.con_foto', true)->json('data.uuid');

    expect(Faltante::query()->where('uuid', $uuid)->sole())->pieza_id->toBe($this->pieza->id)->origen->toBe(OrigenFaltante::Registro)
        ->motivo->toBe('No está en ese estante')->created_by->toBe($buscador->id)->archivo_id->not->toBeNull()
        ->and(PiezaHistorial::query()->where(['pieza_id' => $this->pieza->id, 'maquina' => 'faltante', 'created_by' => $buscador->id])->value('motivo'))->toBe('No está en ese estante')
        // Registrar la diferencia no mueve la pieza: eso lo decide quien la resuelve.
        ->and($this->pieza->refresh()->situacion)->toBe(SituacionPieza::EnEstanteria);
    Event::assertDispatched(FaltanteRegistrado::class, fn (FaltanteRegistrado $e): bool => $e->faltanteUuid === $uuid && $e->piezaUuid === $this->pieza->uuid);
});

it('reenviar el mismo faltante no lo carga dos veces, y una pieza tiene una sola diferencia abierta', function (): void {
    actingAsRolInicial('Depósito y logística');
    $uuid = (string) Str::uuid7();

    ($this->registrar)(['uuid' => $uuid])->assertCreated();
    ($this->registrar)(['uuid' => $uuid])->assertCreated()->assertJsonPath('data.uuid', $uuid);
    ($this->registrar)(['motivo' => 'Tampoco la encontré'])->assertCreated()->assertJsonPath('data.uuid', $uuid);

    expect(Faltante::query()->count())->toBe(1)->and(PiezaHistorial::query()->where('maquina', 'faltante')->count())->toBe(1);
});

it('no registra un faltante sin motivo, de una pieza que no existe o que ya salió del stock', function (): void {
    $deBaja = Deposito::piezaEn($this->estante, 82, 97002);
    $deBaja->forceFill(['situacion' => SituacionPieza::DadaDeBaja, 'estanteria_id' => null])->save();
    actingAsRolInicial('Buscador');

    ($this->registrar)(['motivo' => ''])->assertUnprocessable()->assertJsonValidationErrors('motivo');
    ($this->registrar)(['pieza' => (string) Str::uuid7()])->assertUnprocessable()->assertJsonValidationErrors('pieza');
    ($this->registrar)(['foto' => archivoSubido('nota.txt', 'esto no es una foto')])->assertUnprocessable()->assertJsonValidationErrors('foto');
    ($this->registrar)([], $deBaja)->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_fuera_del_stock');

    expect(Faltante::query()->count())->toBe(0);
});

it('supervisión corrige la ubicación: la pieza queda en la estantería donde estaba y el ajuste se aplica en el momento, con quién y cuándo', function (): void {
    $faltante = ($this->faltante)();
    $supervision = actingAsRolInicial('Supervisión y dirección');

    ($this->resolver)($faltante, ['resolucion' => 'ubicacion_corregida'])->assertUnprocessable()->assertJsonValidationErrors('estanteria');
    ($this->resolver)($faltante, ['resolucion' => 'ubicacion_corregida', 'estanteria' => $this->otroEstante->uuid, 'nota' => 'Estaba un estante más allá'])
        ->assertOk()->assertJsonPath('data.estado', 'resuelto')->assertJsonPath('data.resolucion', 'ubicacion_corregida');

    $ajuste = AjusteStock::query()->sole();
    expect($this->pieza->refresh())->situacion->toBe(SituacionPieza::EnEstanteria)->estanteria_id->toBe($this->otroEstante->id)
        ->and($faltante->refresh())->estado->toBe(EstadoFaltante::Resuelto)->resuelto_por->toBe($supervision->id)->ajuste_stock_id->toBe($ajuste->id)->nota->toBe('Estaba un estante más allá')
        ->and($ajuste)->tipo->value->toBe('ubicacion')->origen->value->toBe('faltante')->aplicado_por->toBe($supervision->id)->aplicado_at->not->toBeNull()
        ->and(PiezaHistorial::query()->where(['pieza_id' => $this->pieza->id, 'estanteria_hacia_id' => $this->otroEstante->id, 'referencia_id' => $faltante->uuid])->exists())->toBeTrue();
});

it('supervisión da la pieza de baja del stock: deja de verse en el mostrador y queda el ajuste con el motivo', function (): void {
    $faltante = ($this->faltante)();
    expect(MostradorPieza::query()->where('pieza_id', $this->pieza->id)->exists())->toBeTrue();
    actingAsRolInicial('Supervisión y dirección');

    ($this->resolver)($faltante, ['resolucion' => 'baja'])->assertOk()->assertJsonPath('data.resolucion', 'baja');

    expect($this->pieza->refresh())->situacion->toBe(SituacionPieza::DadaDeBaja)->estanteria_id->toBeNull()
        ->and(AjusteStock::query()->sole())->tipo->value->toBe('baja')->motivo->toBe('No está en ese estante')
        ->and(MostradorPieza::query()->where('pieza_id', $this->pieza->id)->exists())->toBeFalse();
});

it('si la pieza apareció donde el sistema decía, queda anotado y no se ajusta nada', function (): void {
    $faltante = ($this->faltante)();
    actingAsRolInicial('Supervisión y dirección');

    ($this->resolver)($faltante, ['resolucion' => 'aparecio'])->assertOk();

    expect($this->pieza->refresh())->situacion->toBe(SituacionPieza::EnEstanteria)->estanteria_id->toBe($this->estante->id)
        ->and(AjusteStock::query()->count())->toBe(0)
        ->and($faltante->refresh())->resolucion->value->toBe('aparecio')->ajuste_stock_id->toBeNull()
        ->and(PiezaHistorial::query()->where(['pieza_id' => $this->pieza->id, 'maquina' => 'faltante', 'hacia' => 'aparecio'])->exists())->toBeTrue();
});

it('la pieza que no llegó con su remito y después apareció queda en el destino del remito', function (): void {
    $centro = ubicacion('Centro');
    $logistica = actingAsRolInicial('Depósito y logística');
    $remito = $this->postJson('/api/v1/stock/remitos', ['uuid' => (string) Str::uuid7(), 'origen' => $this->ruta->uuid, 'destino' => $centro->uuid, 'piezas' => [$this->pieza->uuid]])->assertCreated()->json('data.uuid');
    $this->postJson("/api/v1/stock/remitos/{$remito}/despacho")->assertOk();
    $this->postJson("/api/v1/stock/remitos/{$remito}/recepcion", ['lineas' => [['pieza' => $this->pieza->uuid, 'llego' => false, 'motivo' => 'Quedó en la camioneta']]])->assertOk();
    $faltante = Faltante::query()->sole();
    actingAsRolInicial('Supervisión y dirección');

    ($this->resolver)($faltante, ['resolucion' => 'aparecio'])->assertOk();

    expect($faltante->created_by)->toBe($logistica->id)
        ->and($this->pieza->refresh())->situacion->toBe(SituacionPieza::Desarmada)->ubicacion_id->toBe($centro->id)
        ->and(AjusteStock::query()->sole()->tipo->value)->toBe('ubicacion');
});

it('una diferencia ya resuelta no se resuelve de nuevo, y la que nace del rechazo de una orden espera la aprobación de un superior', function (): void {
    $faltante = ($this->faltante)();
    $deRechazo = Faltante::query()->create(['pieza_id' => Deposito::piezaEn($this->estante, 83, 97003)->id, 'origen' => 'rechazo_orden', 'motivo' => 'No está en el vehículo',
        'el_sistema_decia' => 'Zona D · Sector 2', 'estado' => 'esperando_aprobacion', 'created_by' => usuarioConPermisos([])->id]);
    actingAsRolInicial('Supervisión y dirección');

    ($this->resolver)($faltante, ['resolucion' => 'baja'])->assertOk();
    ($this->resolver)($faltante, ['resolucion' => 'baja'])->assertOk();
    ($this->resolver)($faltante, ['resolucion' => 'aparecio'])->assertUnprocessable()->assertJsonPath('errors.regla', 'faltante_ya_resuelto');
    ($this->resolver)($deRechazo, ['resolucion' => 'baja'])->assertUnprocessable()->assertJsonPath('errors.regla', 'faltante_espera_aprobacion');
    actingAsRolInicial('Supervisión y dirección');
    ($this->resolver)($faltante, ['resolucion' => 'baja'])->assertUnprocessable()->assertJsonPath('errors.regla', 'faltante_ya_resuelto');

    expect(AjusteStock::query()->count())->toBe(1)->and($deRechazo->refresh()->estado)->toBe(EstadoFaltante::EsperandoAprobacion);
});

it('no corrige la ubicación a una estantería fuera de uso, ni manda a estantería una pieza con la oblea perdida', function (): void {
    $faltante = ($this->faltante)();
    $sinOblea = Deposito::piezaRecibida($this->ruta->id, 84, 97004);
    $sinOblea->forceFill(['solo_venta_directa' => true])->save();
    $otro = ($this->faltante)($sinOblea);
    $this->otroEstante->forceFill(['activo' => false])->save();
    actingAsRolInicial('Supervisión y dirección');

    ($this->resolver)($faltante, ['resolucion' => 'ubicacion_corregida', 'estanteria' => $this->otroEstante->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'falta_la_estanteria');
    ($this->resolver)($faltante, ['resolucion' => 'ubicacion_corregida', 'estanteria' => (string) Str::uuid7()])->assertUnprocessable()->assertJsonValidationErrors('estanteria');
    ($this->resolver)($otro, ['resolucion' => 'ubicacion_corregida', 'estanteria' => $this->estante->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'oblea_perdida_no_va_a_estanteria');

    expect(Faltante::query()->where('estado', 'resuelto')->count())->toBe(0);
});

it('el control muestra cada diferencia con su motivo, la foto y quién la cargó, y el resumen de los últimos días', function (): void {
    $buscador = actingAsRolInicial('Buscador');
    ($this->registrar)(['foto' => ($this->foto)()])->assertCreated();
    $resuelto = ($this->faltante)(Deposito::piezaEn($this->estante, 85, 97005));
    Faltante::query()->create(['pieza_id' => Deposito::piezaEn($this->estante, 86, 97006)->id, 'origen' => 'registro', 'motivo' => 'Viejo', 'el_sistema_decia' => 'Ruta · D-3',
        'estado' => 'resuelto', 'resolucion' => 'aparecio', 'created_by' => $buscador->id])->forceFill(['created_at' => now()->subDays(45)])->save();
    $supervision = actingAsRolInicial('Supervisión y dirección');
    ($this->resolver)($resuelto, ['resolucion' => 'aparecio'])->assertOk();

    $this->getJson('/api/v1/stock/faltantes/resumen')->assertOk()
        ->assertJsonPath('data', ['dias' => 30, 'registradas' => 2, 'esperando_aprobacion' => 0, 'resueltas' => 1, 'con_foto' => 1]);
    $abierto = $this->getJson('/api/v1/stock/faltantes')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.pieza.uuid', $this->pieza->uuid)->assertJsonPath('data.0.pieza.rp', 97001)->assertJsonPath('data.0.pieza.identificacion', 'RP 97001')
        ->assertJsonPath('data.0.el_sistema_decia', 'Ruta · D-3')->assertJsonPath('data.0.motivo', 'No está en ese estante')
        ->assertJsonPath('data.0.registrado_por', $buscador->name)->assertJsonPath('data.0.estado', 'abierto')
        // La diferencia que no nace del rechazo de una orden la resuelve supervisión acá: no espera ninguna aprobación.
        ->assertJsonPath('data.0.autorizacion_uuid', null)->assertJsonPath('data.0.puede_resolver_ajuste', false)->json('data.0');
    $this->getJson('/api/v1/stock/faltantes?estado=resueltos')->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.resolucion', 'aparecio')->assertJsonPath('data.0.resuelto_por', $supervision->name);

    $this->get($abierto['foto_url'])->assertOk();
    actingAsRolInicial('Vendedor');
    $this->get($abierto['foto_url'], ['Accept' => 'application/json'])->assertForbidden();
});

it('registra el faltante quien busca o trabaja en el depósito; lo mira y lo resuelve solo supervisión', function (): void {
    $faltante = ($this->faltante)();
    $otra = Deposito::piezaEn($this->estante, 87, 97007);

    actingAsRolInicial('Depósito y logística');
    ($this->registrar)([], $otra)->assertCreated();
    $this->getJson('/api/v1/stock/faltantes')->assertForbidden();
    $this->getJson('/api/v1/stock/faltantes/resumen')->assertForbidden();
    ($this->resolver)($faltante, ['resolucion' => 'baja'])->assertForbidden();

    actingAsRolInicial('Solo lectura');
    $this->getJson('/api/v1/stock/faltantes')->assertOk();
    ($this->resolver)($faltante, ['resolucion' => 'baja'])->assertForbidden();
    ($this->registrar)([], $otra)->assertForbidden();

    actingAsRolInicial('Supervisión y dirección');
    ($this->registrar)([], $otra)->assertForbidden();
    expect($faltante->refresh()->estado)->toBe(EstadoFaltante::Abierto);
});

it('quien no busca piezas ni trabaja en el depósito no registra faltantes ni los ve', function (string $rol): void {
    actingAsRolInicial($rol);

    ($this->registrar)()->assertForbidden();
    $this->getJson('/api/v1/stock/faltantes')->assertForbidden();
    expect(Faltante::query()->count())->toBe(0);
})->with(['Vendedor', 'Predio', 'Administración']);

it('los depósitos con sus estanterías también los lee quien pega obleas y quien resuelve faltantes', function (string $permiso): void {
    actingAsWithPermissions([$permiso]);

    $this->getJson('/api/v1/stock/depositos')->assertOk()->assertJsonPath('data.0.nombre', 'Ruta');
})->with(['stock.pegar_oblea', 'stock.resolver_faltante']);

it('sin esos permisos los depósitos no se leen', function (): void {
    actingAsWithPermissions(['stock.registrar_faltante']);

    $this->getJson('/api/v1/stock/depositos')->assertForbidden();
});
