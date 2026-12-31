<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Modules\Casos\Application\Data\FacturaData;
use App\Modules\Casos\Application\Services\ComprobantesDePago;
use App\Modules\Casos\Application\Services\PagoPorFacturas;
use App\Modules\Casos\Application\Services\PaseAlHistorico;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\Compania;
use App\Modules\Casos\Domain\Models\FacturaProveedor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * La factura del proveedor con los vehículos que cubre (§6.1). Si vino "vehículos varios", se carga sin ellos y se
 * completa con el resumen de la compañía.
 */
final readonly class GuardarFacturaAction
{
    public function __construct(
        private ComprobantesDePago $comprobantes,
        private PagoPorFacturas $pagos,
        private PaseAlHistorico $historico,
    ) {}

    public function execute(?string $uuid, FacturaData $datos, ?ArchivoSubido $imagen, int $actorId): FacturaProveedor
    {
        return DB::transaction(function () use ($uuid, $datos, $imagen, $actorId): FacturaProveedor {
            $factura = $uuid === null
                ? new FacturaProveedor(['uuid' => (string) Str::uuid7(), 'created_by' => $actorId])
                : FacturaProveedor::query()->where('uuid', $uuid)->with(['ordenes', 'casos'])->lockForUpdate()->firstOrFail();

            $compania = $datos->companiaUuid === null ? null : Compania::query()->where('uuid', $datos->companiaUuid)->firstOrFail();
            $this->exigirQueNoEsteCargada($factura, $compania?->id, $datos);
            $casos = Caso::query()->whereIn('uuid', array_keys($datos->casos))->whereNotNull('rp')->orderBy('id')->get();
            $this->exigirCoherencia($factura, $datos, array_values($casos->map(static fn (Caso $c): int => $c->id)->all()));

            if ($imagen !== null) {
                $factura->archivo_id = $this->comprobantes->guardar($imagen, 'factura_proveedor', $factura->uuid, $actorId);
            }

            $factura->fill([
                'compania_id' => $compania?->id,
                'emisor_razon_social' => $compania === null ? $datos->emisor : null,
                'tipo_comprobante' => $datos->tipoComprobante,
                'numero' => $datos->numero,
                'fecha' => $datos->fecha,
                'importe_total' => $datos->importeTotal,
                'sin_detalle' => $datos->sinDetalle,
                'updated_by' => $actorId,
            ])->save();

            $cubiertos = [];
            foreach ($casos as $caso) {
                $cubiertos[$caso->id] = ['importe_asignado' => $datos->casos[$caso->uuid], 'created_by' => $actorId, 'created_at' => now()];
            }
            $factura->casos()->sync($cubiertos);

            // Si ya estaba paga, los vehículos que se identifican ahora también quedan pagados.
            $factura->load('ordenes');
            $ultimoPago = $factura->ordenes->max('fecha');
            if ($ultimoPago !== null && $factura->saldo() === 0) {
                $this->pagos->aplicar(array_keys($cubiertos), $ultimoPago->toImmutable(), $actorId);
            }
            // La factura era lo que faltaba de un vehículo ya compactado: pasa al histórico (§6.4).
            foreach ($casos as $caso) {
                $this->historico->evaluar($caso->refresh(), $actorId);
            }

            return $factura;
        });
    }

    private function exigirQueNoEsteCargada(FacturaProveedor $factura, ?int $companiaId, FacturaData $datos): void
    {
        $repetida = FacturaProveedor::query()
            ->where(['compania_id' => $companiaId, 'tipo_comprobante' => $datos->tipoComprobante, 'numero' => $datos->numero])
            ->when($companiaId === null, static fn ($q) => $q->where('emisor_razon_social', $datos->emisor))
            ->when($factura->exists, static fn ($q) => $q->whereKeyNot($factura->id))
            ->exists();

        if ($repetida) {
            throw new ReglaDeNegocioException('factura_repetida', 'Esa factura ya está cargada.');
        }
    }

    /** @param  list<int>  $casoIds */
    private function exigirCoherencia(FacturaProveedor $factura, FacturaData $datos, array $casoIds): void
    {
        if (count($casoIds) !== count($datos->casos)) {
            throw new ReglaDeNegocioException('caso_sin_rp', 'Uno de los vehículos todavía no tiene su alta completa.');
        }

        if ($casoIds === [] && ! $datos->sinDetalle) {
            throw new ReglaDeNegocioException('factura_sin_vehiculos', 'Elegí los vehículos que cubre la factura, o marcala como «vehículos varios».');
        }

        if (array_sum(array_map(intval(...), $datos->casos)) > $datos->importeTotal) {
            throw new ReglaDeNegocioException('importe_excedido', 'Los importes de los vehículos suman más que la factura.');
        }

        if (! $factura->exists) {
            return;
        }

        $pagado = $factura->importe_total - $factura->saldo();

        if ($pagado > 0 && ($datos->importeTotal < $pagado || array_diff($factura->casos->modelKeys(), $casoIds) !== [])) {
            throw new ReglaDeNegocioException('factura_con_pagos', 'La factura ya tiene pagos: no se le puede bajar el importe pagado ni sacar vehículos.');
        }
    }
}
