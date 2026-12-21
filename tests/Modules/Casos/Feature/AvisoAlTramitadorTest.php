<?php

declare(strict_types=1);

use App\Modules\Avisos\Contracts\RegistroMensajesPreseteados;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Models\Compania;
use App\Modules\Casos\Domain\Models\Tramitador;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
    app(RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Vehículo retirado', 'Retiramos el {dominio}, RP {rp}, siniestro {siniestro}.');
});

/** @param  list<string>  $avisos */
function configurarAvisos(Compania $compania, Tramitador $tramitador, array $avisos): void
{
    test()->putJson("/api/v1/avisos/companias/{$compania->id}/tramitadores", ['tramitadores' => [['id' => $tramitador->id, 'avisos' => $avisos]]])->assertOk();
}

it('al registrar un movimiento le avisa al tramitador configurado, y se ve en la ficha', function (): void {
    actingAsRolInicial('Administración');
    $compania = companiaDePrueba();
    configurarAvisos($compania, tramitadorDePrueba($compania), ['vehiculo_retirado']);
    $caso = casoDePrueba(compania: $compania);

    $this->postJson("/api/v1/casos/{$caso->uuid}/movimientos", ['tipo' => 'retiro'])->assertCreated();

    $this->getJson("/api/v1/casos/{$caso->uuid}/avisos")->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'tramitador@e2e.test')
        ->assertJsonPath('data.0.cuerpo', 'Retiramos el ZZ999ZZ, RP '.RP_DE_PRUEBA.', siniestro SIN-E2E-0001.');
});

it('sin ese aviso configurado, o en otra compañía, no sale nada', function (): void {
    actingAsRolInicial('Administración');
    $configurada = companiaDePrueba('Configurada SA');
    configurarAvisos($configurada, tramitadorDePrueba($configurada), ['vehiculo_retirado']);
    $otra = companiaDePrueba('Sin avisos SA');
    tramitadorDePrueba($otra, 'otro@e2e.test');
    $caso = casoDePrueba(compania: $otra);

    $this->postJson("/api/v1/casos/{$caso->uuid}/movimientos", ['tipo' => 'retiro'])->assertCreated();

    expect(DB::table('avisos_destinatarios')->count())->toBe(0);
});

it('todos los movimientos tienen su aviso, salvo lo que vino del sistema anterior', function (): void {
    $sinAviso = array_filter(TipoHito::cases(), fn (TipoHito $h): bool => $h->tipoDeAviso() === null);

    expect(array_values($sinAviso))->toBe([TipoHito::Legado]);
});
