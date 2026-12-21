<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Actions;

use App\Modules\Casos08\Application\Data\Comprobante;
use App\Modules\Casos08\Application\Services\Expediente08;
use App\Modules\Casos08\Domain\Enums\ACargoDe;
use App\Modules\Casos08\Domain\Enums\EntePatente;
use App\Modules\Casos08\Domain\Enums\TipoTenencia;
use App\Modules\Casos08\Domain\Enums\TipoTransferencia;
use App\Modules\Casos08\Domain\Models\Caso08;
use App\Modules\Casos08\Domain\Models\SeguroFlota;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;

/** El vehículo a nombre de Aval (§6.11): estadía y flota, el seguro, las cuotas de patente, las multas y la denuncia. */
final readonly class MantenimientoDel08Action
{
    public function __construct(private Expediente08 $expedientes) {}

    public function abrirTenencia(string $casoUuid, TipoTenencia $tipo, CarbonImmutable $desde, Comprobante $comprobante, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($casoUuid, $tipo, $desde, $comprobante, $actorId): void {
            $this->exigirANombreDeAval($e);

            if ($e->tenencias()->whereNull('hasta')->exists()) {
                throw new ReglaDeNegocioException('tenencia_abierta', 'El vehículo ya está en estadía o en flota: primero registrá la salida.');
            }

            $e->tenencias()->create([
                'tipo' => $tipo, 'desde' => $desde, 'desde_archivo_id' => $this->expedientes->guardar($casoUuid, $comprobante, $actorId),
                'created_by' => $actorId, 'updated_by' => $actorId,
            ]);
        });
    }

    /** Sale de flota (puede volver a venta) o termina la estadía. */
    public function cerrarTenencia(string $casoUuid, string $tenenciaUuid, CarbonImmutable $hasta, Comprobante $comprobante, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($casoUuid, $tenenciaUuid, $hasta, $comprobante, $actorId): void {
            $tenencia = $e->tenencias()->where('uuid', $tenenciaUuid)->whereNull('hasta')->firstOrFail();

            if ($hasta->toDateString() < $tenencia->desde->toDateString()) {
                throw new ReglaDeNegocioException('fecha_invalida', 'La salida no puede ser anterior a la entrada.');
            }

            $tenencia->update(['hasta' => $hasta, 'hasta_archivo_id' => $this->expedientes->guardar($casoUuid, $comprobante, $actorId), 'updated_by' => $actorId]);
        });
    }

    public function registrarSeguro(string $casoUuid, string $tenenciaUuid, string $poliza, int $importe, ?CarbonImmutable $venceEl, Comprobante $comprobante, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($casoUuid, $tenenciaUuid, $poliza, $importe, $venceEl, $comprobante, $actorId): void {
            $tenencia = $e->tenencias()->where('uuid', $tenenciaUuid)->where('tipo', TipoTenencia::Flota->value)->firstOrFail();
            SeguroFlota::query()->create([
                'tenencia_08_id' => $tenencia->id, 'poliza' => $poliza, 'importe_cuota' => $importe, 'vence_el' => $venceEl,
                'archivo_id' => $this->expedientes->guardar($casoUuid, $comprobante, $actorId), 'created_by' => $actorId, 'updated_by' => $actorId,
            ]);
        });
    }

    public function registrarCuota(string $casoUuid, EntePatente $ente, string $periodo, int $importe, CarbonImmutable $venceEl, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($ente, $periodo, $importe, $venceEl, $actorId): void {
            $this->exigirANombreDeAval($e);

            if ($e->cuotas()->where(['ente' => $ente->value, 'periodo' => $periodo])->exists()) {
                throw new ReglaDeNegocioException('cuota_repetida', 'Esa cuota ya está cargada.');
            }

            $e->cuotas()->create([
                'ente' => $ente, 'periodo' => $periodo, 'importe' => $importe, 'vence_el' => $venceEl, 'a_cargo_de' => $this->aCargoDe($e),
                'created_by' => $actorId, 'updated_by' => $actorId,
            ]);
        });
    }

    /** Lo que la da por pagada es el comprobante de pago. */
    public function pagarCuota(string $casoUuid, string $cuotaUuid, CarbonImmutable $fecha, Comprobante $comprobante, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($casoUuid, $cuotaUuid, $fecha, $comprobante, $actorId): void {
            $cuota = $e->cuotas()->where('uuid', $cuotaUuid)->firstOrFail();

            if ($cuota->pagada_at !== null) {
                throw new ReglaDeNegocioException('cuota_pagada', 'Esa cuota ya está pagada.');
            }

            $cuota->update(['pagada_at' => $fecha, 'archivo_pago_id' => $this->expedientes->guardar($casoUuid, $comprobante, $actorId), 'updated_by' => $actorId]);
            $this->expedientes->cerrarSiTermino($e, $actorId);
        });
    }

    public function registrarMulta(string $casoUuid, CarbonImmutable $fecha, int $importe, Comprobante $comprobante, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($casoUuid, $fecha, $importe, $comprobante, $actorId): void {
            $this->exigirANombreDeAval($e);
            $e->multas()->create([
                'fecha' => $fecha, 'importe' => $importe, 'archivo_id' => $this->expedientes->guardar($casoUuid, $comprobante, $actorId),
                'a_cargo_de' => $this->aCargoDe($e), 'created_by' => $actorId, 'updated_by' => $actorId,
            ]);
        });
    }

    public function registrarDenuncia(string $casoUuid, CarbonImmutable $fecha, Comprobante $comprobante, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($casoUuid, $fecha, $comprobante, $actorId): void {
            if ($e->venta_fecha === null) {
                throw new ReglaDeNegocioException('sin_venta', 'Primero registrá a quién se le vendió.');
            }

            $e->denuncia()->updateOrCreate([], [
                'fecha' => $fecha, 'archivo_id' => $this->expedientes->guardar($casoUuid, $comprobante, $actorId), 'created_by' => $actorId, 'updated_by' => $actorId,
            ]);
        });
    }

    /** Cuando la política es caso por caso, se decide en cada uno. */
    public function pedirDenuncia(string $casoUuid, bool $requerida, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, static function (Caso08 $e) use ($requerida, $actorId): void {
            $e->update(['denuncia_requerida' => $requerida, 'updated_by' => $actorId]);
        });
    }

    /** El mantenimiento corre mientras el vehículo está a nombre de Aval, y se corta solo cuando deja de estarlo. */
    private function exigirANombreDeAval(Caso08 $e): void
    {
        $tipos = $e->transferencias()->toBase()->pluck('tipo')->all();

        if (! in_array(TipoTransferencia::AAval->value, $tipos, true) || in_array(TipoTransferencia::ACliente->value, $tipos, true)) {
            throw new ReglaDeNegocioException('no_esta_a_nombre_de_aval', 'El vehículo no está a nombre de Aval: su mantenimiento no se lleva acá.');
        }
    }

    private function aCargoDe(Caso08 $e): ACargoDe
    {
        return $e->venta_fecha === null ? ACargoDe::Aval : ACargoDe::Cliente;
    }
}
