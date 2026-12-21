<?php

declare(strict_types=1);

use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Casos\Application\Actions\RegisterCasoAction;
use App\Modules\Casos\Application\Data\FichaCasoData;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\Variante08;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Tramites\Contracts\TramiteDeCaso;
use App\Modules\Tramites\Domain\Models\Tramite;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    actingAsRolInicial('Administración');
    $ficha = fichaDePrueba(TipoCaso::Formulario08, 'ZZ999ZZ');
    $this->caso = app(RegisterCasoAction::class)->execute(new FichaCasoData(...[...get_object_vars($ficha), 'variante08' => Variante08::RecuperoRobo]), actorDePrueba());
    $this->vuelve = function (): void {
        actingAsRolInicial('Supervisión y dirección');
        $this->postJson("/api/v1/casos08/{$this->caso->uuid}/vuelve-a-la-baja", ['motivo' => 'La deuda supera el valor'])->assertOk();
        actingAsRolInicial('Administración');
    };
    $this->elegir = fn (string $circuito) => $this->postJson("/api/v1/tramites/por-definir/{$this->caso->uuid}", ['circuito' => $circuito]);
});

it('el 08 que vuelve a la baja queda a la vista y administración se entera, sin abrirle un trámite por su cuenta', function (): void {
    ($this->vuelve)();

    $this->getJson('/api/v1/tramites/por-definir')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.caso_uuid', $this->caso->uuid);
    expect(Tramite::query()->count())->toBe(0)->and(Aviso::query()->where('tipo', 'baja_por_definir')->count())->toBe(1)
        ->and(app(TramiteDeCaso::class)->aptitud($this->caso->id)->apto)->toBeFalse();
});

it('administración elige el tipo de baja y nace su trámite, que sigue el camino de cualquiera', function (string $circuito): void {
    ($this->vuelve)();

    $uuid = ($this->elegir)($circuito)->assertOk()->assertJsonPath('data.circuito', $circuito)->assertJsonPath('data.estado', 'armando')->json('data.uuid');
    expect(($this->elegir)($circuito)->assertOk()->json('data.uuid'))->toBe($uuid)->and(Tramite::query()->count())->toBe(1);
    $this->getJson('/api/v1/tramites/por-definir')->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/tramites/bandeja?cola=por_enviar')->assertJsonPath('data.0.uuid', $uuid);

    ($this->elegir)($circuito === 'fisica_04d' ? 'digital_ipv' : 'fisica_04d')->assertUnprocessable()->assertJsonPath('errors.regla', 'tipo_de_baja_ya_elegido');
})->with(['fisica_04d', 'digital_ipv']);

it('si el vehículo ya había llegado, el trámite nace para finalizar', function (): void {
    event(new VehiculoRecibido($this->caso->id, fake()->uuid(), false, null));
    ($this->vuelve)();
    ($this->elegir)('fisica_04d')->assertOk();

    $this->getJson('/api/v1/tramites/bandeja?cola=finalizar')->assertJsonCount(1, 'data')->assertJsonPath('data.0.en_deposito', true);
});

it('no se elige para un 08 que no volvió, ni para uno anulado, ni sin permiso', function (): void {
    ($this->elegir)('fisica_04d')->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_sin_baja_por_definir');

    ($this->vuelve)();
    actingAsRolInicial('Supervisión y dirección');
    ($this->elegir)('fisica_04d')->assertForbidden();

    actingAsRolInicial('Administración');
    ($this->elegir)('baja_04c')->assertUnprocessable();
    Caso::query()->whereKey($this->caso->id)->update(['estado' => 'anulado', 'anulado_at' => now(), 'anulado_motivo' => 'Se cayó']);
    ($this->elegir)('fisica_04d')->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_anulado');
    $this->getJson('/api/v1/tramites/por-definir')->assertJsonCount(0, 'data');
});
