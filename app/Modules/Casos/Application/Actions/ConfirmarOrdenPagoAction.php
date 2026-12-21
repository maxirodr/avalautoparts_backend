<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Modules\Casos\Application\Services\ComprobantesDePago;
use App\Modules\Casos\Application\Services\PagoPorFacturas;
use App\Modules\Casos\Domain\Models\FacturaProveedor;
use App\Modules\Casos\Domain\Models\OrdenPago;
use App\Modules\Casos\Events\OrdenDePagoConfirmada;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Secuencias\Secuencias;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Un pago sobre una o varias facturas del proveedor (§6.1): se imputa solo, sale un comprobante y un aviso. Pagar
 * factura por factura es una orden con una sola. Confirmar dos veces la misma orden no imputa dos veces.
 */
final readonly class ConfirmarOrdenPagoAction
{
    private const string SECUENCIA = 'orden_pago';

    public function __construct(
        private Secuencias $secuencias,
        private ComprobantesDePago $comprobantes,
        private PagoPorFacturas $pagos,
        private Dispatcher $eventos,
    ) {}

    /** @param  non-empty-array<string, int|null>  $facturas  uuid => importe en centavos; null = todo lo que falta pagar */
    public function execute(string $ordenUuid, array $facturas, CarbonImmutable $fecha, string $medio, ?ArchivoSubido $comprobante, int $actorId): OrdenPago
    {
        return DB::transaction(function () use ($ordenUuid, $facturas, $fecha, $medio, $comprobante, $actorId): OrdenPago {
            // El candado sobre las facturas serializa dos confirmaciones a la vez; después se mira si la orden ya está.
            $elegidas = FacturaProveedor::query()->whereIn('uuid', array_keys($facturas))->orderBy('id')->lockForUpdate()->with(['ordenes', 'casos'])->get();
            $existente = OrdenPago::query()->where('uuid', $ordenUuid)->lockForUpdate()->first();

            if ($existente !== null) {
                return $existente;
            }

            if ($elegidas->count() !== count($facturas)) {
                throw (new ModelNotFoundException)->setModel(FacturaProveedor::class);
            }

            if ($elegidas->unique(static fn (FacturaProveedor $f): string => $f->compania_id.'|'.$f->emisor_razon_social)->count() > 1) {
                throw new ReglaDeNegocioException('proveedores_distintos', 'Todas las facturas de la orden tienen que ser del mismo proveedor.');
            }

            $imputado = [];
            foreach ($elegidas as $factura) {
                $importe = $facturas[$factura->uuid] ?? $factura->saldo();

                if ($importe <= 0 || $importe > $factura->saldo()) {
                    throw new ReglaDeNegocioException('importe_invalido', "La factura {$factura->numero} no tiene ese importe pendiente de pago.");
                }

                $imputado[$factura->id] = ['importe_imputado' => $importe];
            }

            $orden = OrdenPago::query()->create([
                'uuid' => $ordenUuid,
                'numero' => $this->secuencias->siguiente(self::SECUENCIA),
                'compania_id' => $elegidas->first()?->compania_id,
                'fecha' => $fecha,
                'importe_total' => array_sum(array_column($imputado, 'importe_imputado')),
                'medio' => $medio,
                'archivo_id' => $comprobante === null ? null : $this->comprobantes->guardar($comprobante, 'orden_pago', $ordenUuid, $actorId),
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
            $orden->facturas()->attach($imputado);

            $casoIds = array_values(array_unique($elegidas->flatMap(static fn (FacturaProveedor $f): array => $f->casos->modelKeys())->map(intval(...))->all()));
            $this->pagos->aplicar($casoIds, $fecha, $actorId);
            $this->eventos->dispatch(new OrdenDePagoConfirmada($orden->uuid));

            return $orden;
        });
    }
}
