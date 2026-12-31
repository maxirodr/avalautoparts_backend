<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Modules\Ordenes\Domain\Enums\AreaDesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoEnvioADesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoPedidoMovimiento;
use App\Modules\Ordenes\Domain\Models\EnvioADesarme;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\PedidoMovimiento;
use App\Modules\Ordenes\Events\PedidoMovimientoCerrado;
use App\Modules\Ordenes\Events\PedidoMovimientoGenerado;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * «La orden genera sola el pedido de movimiento al equipo de grúas» (§6.5): mientras alguna orden espere el auto —o
 * logística lo haya mandado al desarme de interior y todavía no haya llegado (§6.1)— hay un
 * pedido abierto por vehículo y destino, uno solo; cuando ninguna lo espera, se cierra solo: cumplido si el vehículo
 * quedó donde se hace ese desarme, o porque ya no hace falta. El traslado en sí es el cambio de ubicación de Predio.
 * Del vehículo partido el pedido es por parte (§6.4, D-281): se mueve el chasis o la cabina, el que tiene la pieza.
 */
final readonly class PedidosDeMovimiento
{
    public function __construct(private Encaminamiento $encaminamiento) {}

    /** Después de cada cambio de una orden que espera el auto (o deja de esperarlo). Llamarlo de más no hace nada. */
    public function sincronizar(int $casoId, AreaDesarme $area, ?int $estructuraId, ?int $actorId): void
    {
        DB::transaction(function () use ($casoId, $area, $estructuraId, $actorId): void {
            $abierto = $this->abierto($casoId, $area, $estructuraId, bloquear: true);
            $esperan = OrdenDesarme::query()->where('caso_id', $casoId)->where('area', $area->value)
                ->where('estructura_id', $estructuraId)
                ->where('estado', EstadoOrden::EsperandoAuto->value)->exists()
                // …o logística lo mandó al desarme de interior y todavía no llegó (§6.1).
                || ($area === AreaDesarme::Interior && EnvioADesarme::query()->where('caso_id', $casoId)->where('estructura_id', $estructuraId)
                    ->where('estado', EstadoEnvioADesarme::Pendiente->value)->exists());
            $ubicacionId = $this->encaminamiento->ubicacionDe($casoId, $estructuraId);

            match (true) {
                $esperan && $abierto === null && $ubicacionId !== null => $this->generar($casoId, $area, $estructuraId, $ubicacionId, $actorId),
                ! $esperan && $abierto !== null => $this->cerrar($abierto, $ubicacionId, $actorId),
                default => null,
            };
        });
    }

    public function abierto(int $casoId, AreaDesarme $area, ?int $estructuraId, bool $bloquear = false): ?PedidoMovimiento
    {
        $query = PedidoMovimiento::query()->where('caso_id', $casoId)->where('area', $area->value)
            ->where('estructura_id', $estructuraId)
            ->whereIn('estado', EstadoPedidoMovimiento::abiertos());

        return $bloquear ? $query->lockForUpdate()->first() : $query->first();
    }

    private function generar(int $casoId, AreaDesarme $area, ?int $estructuraId, int $ubicacionId, ?int $actorId): void
    {
        try {
            $pedido = DB::transaction(fn (): PedidoMovimiento => PedidoMovimiento::query()->create([
                'caso_id' => $casoId,
                'estructura_id' => $estructuraId,
                'area' => $area,
                'estado' => EstadoPedidoMovimiento::Pendiente,
                'origen_ubicacion_id' => $ubicacionId,
                'created_by' => $actorId,
            ]));
        } catch (UniqueConstraintViolationException) {
            // Otra orden del mismo vehículo lo pidió en el mismo momento: es ese pedido (uk_pedidos_movimiento_abierto).
            return;
        }

        event(new PedidoMovimientoGenerado($pedido->id, $pedido->uuid, $casoId, $area->value, $actorId));
    }

    private function cerrar(PedidoMovimiento $pedido, ?int $ubicacionId, ?int $actorId): void
    {
        $llego = $ubicacionId !== null && $this->encaminamiento->seDesarmaAhi($ubicacionId, $pedido->area);

        $pedido->forceFill([
            'estado' => $llego ? EstadoPedidoMovimiento::Cumplido : EstadoPedidoMovimiento::Cancelado,
            'destino_ubicacion_id' => $llego ? $ubicacionId : null,
            'cerrado_at' => CarbonImmutable::now(),
            'cerrado_por' => $actorId,
        ])->save();

        event(new PedidoMovimientoCerrado($pedido->id, $pedido->uuid, $pedido->caso_id, $llego, $actorId));
    }
}
