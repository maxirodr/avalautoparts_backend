<?php

declare(strict_types=1);

use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\TipoVehiculo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogoVigencia;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    sembrarBase();
    $this->travelTo(CarbonImmutable::parse('2026-12-01 23:30', 'America/Argentina/Buenos_Aires'));
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    actingAsRolInicial('Administración');
    $this->pieza = PiezaCatalogo::factory()->inactiva()->create();
    $this->cambiar = fn (bool $pedida, ?string $desde = null) => $this->putJson('/api/v1/tramites/catalogo/pedidas', ['piezas' => [$this->pieza->uuid], 'pedida' => $pedida, 'desde' => $desde]);
    $this->sePide = fn (): bool => collect(app(CatalogoPiezas::class)->paraTipoVehiculo(TipoVehiculo::Auto))->contains(fn ($p) => $p->uuid === $this->pieza->uuid);
    $this->fila = fn (): array => collect($this->getJson('/api/v1/tramites/catalogo')->assertOk()->json('data.piezas'))->firstWhere('uuid', $this->pieza->uuid);
});

it('activar una pieza hoy hace que se proponga, y desactivarla deja de proponerla sin borrar su historia', function (): void {
    ($this->cambiar)(true)->assertOk();
    expect(($this->sePide)())->toBeTrue()->and(($this->fila)()['desde'])->toBe('2026-12-01');

    $this->travel(5)->days();
    ($this->cambiar)(false)->assertOk();

    expect(($this->sePide)())->toBeFalse()
        ->and(PiezaCatalogoVigencia::query()->orderBy('id')->get()->map(fn ($v) => [$v->pedida, $v->desde->toDateString(), $v->hasta?->toDateString()])->all())
        ->toBe([[true, '2026-12-01', '2026-12-06'], [false, '2026-12-06', null]]);
});

it('un cambio con fecha futura espera a su día, y antes se puede deshacer', function (): void {
    ($this->cambiar)(true, '2026-12-10')->assertOk();
    expect(($this->sePide)())->toBeFalse()->and(($this->fila)()['cambio_programado'])->toBe(['pedida' => true, 'desde' => '2026-12-10']);

    ($this->cambiar)(false)->assertOk();
    expect(($this->fila)()['cambio_programado'])->toBeNull();

    ($this->cambiar)(true, '2026-12-10')->assertOk();
    $this->artisan('tramites:aplicar-catalogo')->assertSuccessful();
    expect(($this->sePide)())->toBeFalse();
    $this->travelTo(CarbonImmutable::parse('2026-12-10 00:05', 'America/Argentina/Buenos_Aires'));
    $this->artisan('tramites:aplicar-catalogo')->assertSuccessful();
    expect(($this->sePide)())->toBeTrue();
});

it('repetir lo mismo no agrega nada, y cambiar de idea en el día corrige el mismo período', function (): void {
    ($this->cambiar)(true)->assertOk();
    ($this->cambiar)(true)->assertOk();
    ($this->cambiar)(false)->assertOk();

    expect(PiezaCatalogoVigencia::query()->sole()->pedida)->toBeFalse()->and(($this->sePide)())->toBeFalse();
});

it('no rige hacia atrás y necesita su permiso', function (): void {
    ($this->cambiar)(true, '2026-11-30')->assertUnprocessable()->assertJsonPath('errors.regla', 'vigencia_pasada');
    actingAsRolInicial('Vendedor');
    ($this->cambiar)(true)->assertForbidden();
});
