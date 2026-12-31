<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\TramiteDeLasPiezas;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Infrastructure\Listeners\PasarAlHistoricoAlFinalizarElTramite;
use App\Modules\Tramites\Events\TramiteFinalizado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/* E2-STK-05 · §6.4 «al cargarse la constancia de compactación el caso pasa al histórico, salvo que quede algo abierto». */

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
    $this->travelTo('2026-12-21 12:00:00');
    $this->compania = companiaDePrueba();
    actingAsRolInicial('Administración');
    // El trámite de las piezas lo sabe Tramites: acá se dice si sigue abierto.
    $this->tramite = new class implements TramiteDeLasPiezas
    {
        public bool $abierto = false;

        public function sinFinalizar(int $casoId): bool
        {
            return $this->abierto;
        }
    };
    app()->instance(TramiteDeLasPiezas::class, $this->tramite);

    $this->constancia = fn (Caso $caso) => $this->post("/api/v1/casos/{$caso->uuid}/documentos",
        ['tipo' => 'constancia_compactacion', 'archivo' => archivoSubido('constancia.pdf', "%PDF-1.4\n% constancia {$caso->id}\n%%EOF")], ['Accept' => 'application/json'])->assertCreated();
    $this->factura = fn (Caso $caso): string => $this->postJson('/api/v1/casos/facturas', ['compania' => $this->compania->uuid, 'tipo_comprobante' => 'FA',
        'numero' => '0001-00000077', 'fecha' => '2026-12-10', 'importe_total' => 300000, 'casos' => [['caso' => $caso->uuid]]])->assertCreated()->json('data.uuid');
    $this->pago = fn (string $factura) => $this->postJson('/api/v1/casos/ordenes-pago', ['uuid' => (string) Str::uuid(), 'fecha' => '2026-12-18',
        'medio' => 'Transferencia', 'facturas' => [['factura' => $factura]]])->assertCreated();
});

it('al cargarse la constancia de compactación el caso pasa al histórico si no le queda nada abierto', function (): void {
    $caso = casoDePrueba(compania: $this->compania);
    ($this->pago)(($this->factura)($caso));

    ($this->constancia)($caso);

    $caso->refresh();
    expect($caso->estado)->toBe(CasoEstado::Historico)->and($caso->historico_at)->not->toBeNull()
        ->and(DB::table('casos_estados_historial')->where('caso_id', $caso->id)->where('estado_hacia', 'historico')->value('motivo'))->toContain('constancia');
});

it('sin la constancia cargada el caso sigue a la vista aunque esté todo cerrado', function (): void {
    $caso = casoDePrueba(compania: $this->compania);

    ($this->pago)(($this->factura)($caso));

    expect($caso->refresh()->estado)->toBe(CasoEstado::Activo);
});

it('con el pago pendiente sigue a la vista y pasa al histórico cuando se paga', function (): void {
    $caso = casoDePrueba(compania: $this->compania);
    $factura = ($this->factura)($caso);

    ($this->constancia)($caso);
    expect($caso->refresh()->estado)->toBe(CasoEstado::Activo);

    ($this->pago)($factura);
    expect($caso->refresh()->estado)->toBe(CasoEstado::Historico);
});

it('sin la factura del proveedor sigue a la vista y pasa al histórico cuando se carga', function (): void {
    $caso = casoDePrueba(compania: $this->compania);
    $this->putJson("/api/v1/casos/{$caso->uuid}/costo", ['costo' => 300000, 'estado_pago' => 'pagado', 'fecha_pago' => '2026-12-10'])->assertOk();

    ($this->constancia)($caso);
    expect($caso->refresh()->estado)->toBe(CasoEstado::Activo);

    ($this->factura)($caso);
    expect($caso->refresh()->estado)->toBe(CasoEstado::Historico);
});

it('con el trámite de las piezas sin finalizar sigue a la vista y pasa al histórico cuando el ente lo finaliza', function (): void {
    $caso = casoDePrueba(compania: $this->compania);
    ($this->pago)(($this->factura)($caso));
    $this->tramite->abierto = true;

    ($this->constancia)($caso);
    expect($caso->refresh()->estado)->toBe(CasoEstado::Activo);

    $this->tramite->abierto = false;
    app(PasarAlHistoricoAlFinalizarElTramite::class)->handle(new TramiteFinalizado($caso->id, (string) Str::uuid7(), null));
    expect($caso->refresh()->estado)->toBe(CasoEstado::Historico);
});

it('un 04C sin costo no espera pago ni factura para pasar al histórico', function (): void {
    $compania = companiaDePrueba('Aseguradora Sin Costo SA', ['costo_04c' => 'sin_costo']);
    $caso = casoDePrueba(TipoCaso::Baja04c, compania: $compania);

    ($this->constancia)($caso);

    expect($caso->refresh()->estado)->toBe(CasoEstado::Historico);
});
