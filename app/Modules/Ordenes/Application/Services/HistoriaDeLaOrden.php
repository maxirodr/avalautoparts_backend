<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\OrdenHistorial;
use Carbon\CarbonImmutable;

/**
 * Cambia el estado de la orden y deja el renglón en su historia, con quién y cuándo (§6.10 «cuánto tarda»). Es el único
 * lugar donde una orden cambia de estado: por eso acá se mantiene al día el pedido a las grúas del vehículo que espera.
 */
final readonly class HistoriaDeLaOrden
{
    public function __construct(private PedidosDeMovimiento $movimientos) {}

    /** @param  array<string, mixed>  $cambios */
    public function pasar(OrdenDesarme $orden, EstadoOrden $hacia, ?int $actorId, array $cambios = [], ?string $motivo = null): void
    {
        $desde = $orden->exists ? $orden->estado : null;
        $orden->forceFill([...$cambios, 'estado' => $hacia, 'updated_by' => $actorId])->save();

        OrdenHistorial::query()->create([
            'orden_id' => $orden->id,
            'estado_desde' => $desde,
            'estado_hacia' => $hacia,
            'motivo' => $motivo === null ? null : mb_substr($motivo, 0, 255),
            'created_at' => CarbonImmutable::now(),
            'created_by' => $actorId,
        ]);

        if ($desde === EstadoOrden::EsperandoAuto || $hacia === EstadoOrden::EsperandoAuto) {
            $this->movimientos->sincronizar($orden->caso_id, $orden->area, $orden->estructura_id, $actorId);
        }
    }
}
