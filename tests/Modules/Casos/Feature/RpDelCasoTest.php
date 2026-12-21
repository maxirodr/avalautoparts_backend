<?php

declare(strict_types=1);

use App\Modules\Casos\Application\Actions\CompletePorIdentificarAction;
use App\Modules\Casos\Application\Actions\RegisterCasoAction;
use App\Modules\Casos\Application\Services\CambioDeEstadoCaso;
use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Contracts\RegistrarCasoPorIdentificar;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Exceptions\CasoNoSeBorra;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\CasoEstadoHistorial;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
});

it('cada alta toma el RP siguiente', function (): void {
    expect([casoDePrueba()->rp, casoDePrueba()->rp, casoDePrueba()->rp])
        ->toBe([RP_DE_PRUEBA, RP_DE_PRUEBA + 1, RP_DE_PRUEBA + 2]);
});

it('el RP de un caso anulado no se vuelve a usar', function (): void {
    $anulado = casoDePrueba();
    $anulado->anulado_at = now();
    $anulado->anulado_motivo = 'Cargado dos veces';
    DB::transaction(fn () => app(CambioDeEstadoCaso::class)->aplicar($anulado, CasoEstado::Anulado, null, 'Cargado dos veces'));

    expect(casoDePrueba()->rp)->toBe(RP_DE_PRUEBA + 1)
        ->and($anulado->refresh()->rp)->toBe(RP_DE_PRUEBA)
        ->and($anulado->estado)->toBe(CasoEstado::Anulado);
});

it('la base no deja repetir un RP, cambiarlo ni borrar el caso', function (): void {
    $caso = casoDePrueba();
    $otro = casoDePrueba();

    expect(fn () => DB::table('casos')->insert([
        'uuid' => (string) Str::uuid(), 'rp' => $caso->rp, 'tipo_caso' => 'baja_04d', 'estado' => 'activo', 'estado_desde_at' => now(),
    ]))->toThrow(QueryException::class, 'uk_casos_rp')
        ->and(fn () => DB::table('casos')->where('id', $otro->id)->update(['rp' => RP_DE_PRUEBA + 50]))->toThrow(QueryException::class, 'no se cambia nunca')
        ->and(fn () => DB::table('casos')->where('id', $caso->id)->delete())->toThrow(QueryException::class, 'no se borra')
        ->and(fn () => $caso->delete())->toThrow(CasoNoSeBorra::class);
});

it('un caso activo sin RP no entra en la base', function (): void {
    expect(fn () => DB::table('casos')->insert([
        'uuid' => (string) Str::uuid(), 'rp' => null, 'tipo_caso' => 'baja_04d', 'estado' => 'activo', 'estado_desde_at' => now(),
    ]))->toThrow(QueryException::class, 'chk_casos_rp');
});

it('dos altas a la vez no pueden tomar el mismo RP: la segunda espera a la primera', function (): void {
    casoDePrueba(); // La transacción del test queda abierta con la secuencia tomada.

    config(['database.connections.otra_caja' => config('database.connections.'.DB::getDefaultConnection())]);
    $otra = DB::connection('otra_caja');
    $otra->statement('SET SESSION innodb_lock_wait_timeout = 1');

    try {
        expect(fn () => $otra->transaction(fn () => $otra->table('secuencias')->where('nombre', 'rp')->lockForUpdate()->first()))
            ->toThrow(QueryException::class, 'Lock wait timeout');
    } finally {
        DB::purge('otra_caja');
    }
});

it('si el alta falla no queda caso y el RP no se pierde', function (): void {
    $conPiezaInexistente = fichaDePrueba(piezas: [new PiezaPedidaData((string) Str::uuid(), true)]);

    expect(fn () => app(RegisterCasoAction::class)->execute($conPiezaInexistente, actorDePrueba()))
        ->toThrow(ReglaDeNegocioException::class, 'no está en el catálogo')
        ->and(Caso::query()->count())->toBe(0)
        ->and(casoDePrueba()->rp)->toBe(RP_DE_PRUEBA);
});

it('el vehículo por identificar no tiene RP y lo recibe al completar el alta', function (): void {
    $uuid = (string) Str::uuid();
    app(RegistrarCasoPorIdentificar::class)->registrar($uuid, 'zz 999 zz', 'Llegó sin papeles', null);
    $caso = Caso::query()->where('uuid', $uuid)->firstOrFail();

    expect($caso->rp)->toBeNull()
        ->and($caso->estado)->toBe(CasoEstado::PorIdentificar)
        ->and(casoDePrueba()->rp)->toBe(RP_DE_PRUEBA);

    app(CompletePorIdentificarAction::class)->execute($uuid, fichaDePrueba(), actorDePrueba());

    expect($caso->refresh()->rp)->toBe(RP_DE_PRUEBA + 1)
        ->and($caso->estado)->toBe(CasoEstado::Activo)
        ->and(CasoEstadoHistorial::query()->where('caso_id', $caso->id)->orderBy('id')->get()->map(fn ($h) => $h->estado_hacia->value)->all())
        ->toBe(['por_identificar', 'activo'])
        ->and(fn () => app(CompletePorIdentificarAction::class)->execute($uuid, fichaDePrueba(), actorDePrueba()))
        ->toThrow(ReglaDeNegocioException::class, 'ya tiene su alta completa');
});
