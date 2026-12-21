<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Actions;

use App\Modules\Casos\Contracts\CircuitoDel08;
use App\Modules\Casos08\Application\Services\Expediente08;
use App\Modules\Casos08\Domain\Models\Caso08;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * El 08 antieconómico vuelve al circuito de baja (§6.11). El sistema no calcula si lo es: registra la decisión, con su
 * fecha y quién la tomó. Conserva la factura de compra que traía.
 */
final readonly class VolverALaBajaAction
{
    public function __construct(
        private Expediente08 $expedientes,
        private CircuitoDel08 $circuito,
    ) {}

    public function execute(string $casoUuid, string $motivo, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($motivo, $actorId): void {
            if ($e->venta_fecha !== null) {
                throw new ReglaDeNegocioException('ya_vendido', 'El vehículo ya se vendió: no puede volver a la baja.');
            }

            $e->update(['decidido_desarmar_at' => now(), 'decidido_desarmar_por' => $actorId, 'decidido_desarmar_motivo' => $motivo, 'updated_by' => $actorId]);
            $this->circuito->volverALaBaja($e->caso_id, $actorId);
        });
    }
}
