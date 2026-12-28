<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\RegistrarCasoPorIdentificar;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Identidad\Domain\Models\RegistroActividad;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
});

/** Administración pide la anulación y devuelve el uuid del pedido. */
function pedirAnulacion(Caso $caso, string $motivo = 'La compañía anuló la asignación'): string
{
    actingAsRolInicial('Administración');

    return test()->postJson("/api/v1/casos/{$caso->uuid}/anulacion", ['motivo' => $motivo])->assertCreated()->json('data.anulacion.pedido');
}

it('la anulación espera la autorización: hasta entonces el caso sigue en curso', function (): void {
    $caso = casoDePrueba();
    $pedido = pedirAnulacion($caso);

    expect($caso->refresh()->estado)->toBe(CasoEstado::Activo)
        // Pedirla de nuevo no abre otro pedido.
        ->and(pedirAnulacion($caso))->toBe($pedido);
});

it('al autorizarla queda anulado con motivo y autorización, conserva su RP y sale de la lista de trabajo', function (): void {
    $caso = casoDePrueba();
    $pedido = pedirAnulacion($caso);
    $superior = actingAsRolInicial('Supervisión y dirección');

    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertOk();

    $caso->refresh();
    expect($caso->estado)->toBe(CasoEstado::Anulado)
        ->and($caso->rp)->toBe(RP_DE_PRUEBA)
        ->and($caso->anulado_motivo)->toBe('La compañía anuló la asignación')
        ->and($caso->anulado_autorizado_por)->toBe($superior->id)
        ->and($caso->anulado_por)->not->toBe($superior->id)
        ->and(DB::table('casos')->where('id', $caso->id)->value('anulado_autorizacion_id'))->not->toBeNull()
        ->and($caso->ultimo_hito)->toBe('anulacion')
        ->and(casoDePrueba(dominio: 'ZZ888ZZ')->rp)->toBe(RP_DE_PRUEBA + 1);

    actingAsRolInicial('Administración');
    expect($this->getJson('/api/v1/casos')->json('data.*.uuid'))->not->toContain($caso->uuid);
    $this->getJson("/api/v1/casos/{$caso->uuid}")->assertOk()->assertJsonPath('data.anulacion.motivo', 'La compañía anuló la asignación');
    $this->postJson("/api/v1/casos/{$caso->uuid}/anulacion", ['motivo' => 'Otra vez'])->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_no_anulable');
});

it('administración no autoriza la anulación, y si la rechazan el caso sigue', function (): void {
    $caso = casoDePrueba();
    $pedido = pedirAnulacion($caso);

    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertForbidden();

    actingAsRolInicial('Supervisión y dirección');
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/rechazar", ['motivo' => 'Ya está llegando'])->assertOk();
    expect($caso->refresh()->estado)->toBe(CasoEstado::Activo);
});

it('si el caso se cerró mientras esperaba, no se anula y el pedido queda pendiente', function (): void {
    $caso = casoDePrueba();
    $pedido = pedirAnulacion($caso);
    DB::table('casos')->where('id', $caso->id)->update(['estado' => 'historico']);

    actingAsRolInicial('Supervisión y dirección');
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertUnprocessable();

    expect($caso->refresh()->estado)->toBe(CasoEstado::Historico)
        ->and(DB::table('autorizaciones')->where('uuid', $pedido)->value('estado'))->toBe('pendiente');
});

it('sin motivo, sin permiso o por identificar no se pide', function (): void {
    $caso = casoDePrueba();
    $sinCaso = (string) Str::uuid();
    app(RegistrarCasoPorIdentificar::class)->registrar($sinCaso, null, null, null);
    actingAsRolInicial('Administración');

    $this->postJson("/api/v1/casos/{$caso->uuid}/anulacion")->assertUnprocessable()->assertJsonStructure(['errors' => ['motivo']]);
    $this->postJson("/api/v1/casos/{$sinCaso}/anulacion", ['motivo' => 'X'])->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_sin_rp');

    actingAsRolInicial('Solo lectura');
    $this->postJson("/api/v1/casos/{$caso->uuid}/anulacion", ['motivo' => 'X'])->assertForbidden();
});

it('el caso complicado lo pone y lo levanta quien tiene el permiso, y queda registrado', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Supervisión y dirección');

    $this->postJson("/api/v1/casos/{$caso->uuid}/complicado", ['motivo' => 'Papeles en revisión'])->assertOk()
        ->assertJsonPath('data.complicado', true)->assertJsonPath('data.complicado_motivo', 'Papeles en revisión');
    expect(app(CasoBloqueos::class)->estaComplicado($caso->id))->toBeTrue();

    $this->deleteJson("/api/v1/casos/{$caso->uuid}/complicado")->assertOk()->assertJsonPath('data.complicado', false);
    expect(app(CasoBloqueos::class)->estaComplicado($caso->id))->toBeFalse()
        ->and(RegistroActividad::query()->whereIn('accion', ['casos.complicado_marcado', 'casos.complicado_levantado'])->count())->toBe(2);
});

it('poner y levantar la marca son dos permisos distintos, y administración no tiene ninguno', function (): void {
    $caso = casoDePrueba();
    $url = "/api/v1/casos/{$caso->uuid}/complicado";

    actingAsRolInicial('Administración');
    $this->postJson($url, ['motivo' => 'X'])->assertForbidden();

    actingAsWithPermissions(['casos.marcar_complicado']);
    $this->postJson($url, ['motivo' => 'X'])->assertOk();
    $this->deleteJson($url)->assertForbidden();
    expect($caso->refresh()->complicado)->toBeTrue();
});

it('al anularlo se le avisa a la compañía, y el caso queda con su pago y su factura a la vista', function (): void {
    app(App\Modules\Avisos\Contracts\RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Caso anulado', 'Anulamos el {dominio}, RP {rp}.');
    actingAsRolInicial('Administración');
    $compania = companiaDePrueba();
    $tramitador = tramitadorDePrueba($compania);
    $this->putJson("/api/v1/avisos/companias/{$compania->id}/tramitadores", ['tramitadores' => [['id' => $tramitador->id, 'avisos' => ['caso_anulado']]]])->assertOk();
    $caso = casoDePrueba(compania: $compania);
    $this->putJson("/api/v1/casos/{$caso->uuid}/costo", ['costo' => 300000, 'estado_pago' => 'pagado', 'fecha_pago' => '2026-12-10'])->assertOk();
    $this->postJson('/api/v1/casos/facturas', [
        'compania' => $compania->uuid, 'tipo_comprobante' => 'FA', 'numero' => '0001-00000009', 'fecha' => '2026-12-10', 'importe_total' => 300000,
        'casos' => [['caso' => $caso->uuid]],
    ])->assertCreated();

    $pedido = pedirAnulacion($caso);
    actingAsRolInicial('Supervisión y dirección');
    $this->postJson("/api/v1/identidad/autorizaciones/{$pedido}/aprobar")->assertOk();

    actingAsRolInicial('Administración');
    $this->getJson("/api/v1/casos/{$caso->uuid}/avisos")->assertOk()
        ->assertJsonPath('data.0.email', 'tramitador@e2e.test')
        ->assertJsonPath('data.0.cuerpo', 'Anulamos el ZZ999ZZ, RP '.RP_DE_PRUEBA.'.');
    $this->getJson("/api/v1/casos/{$caso->uuid}")->assertOk()
        ->assertJsonPath('data.estado_pago.valor', 'pagado')
        ->assertJsonPath('data.facturas.0.numero', '0001-00000009');
});
