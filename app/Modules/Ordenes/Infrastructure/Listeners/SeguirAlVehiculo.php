<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Listeners;

use App\Modules\Ordenes\Application\Services\Encaminamiento;
use App\Modules\Ordenes\Application\Services\HistoriaDeLaOrden;
use App\Modules\Ordenes\Application\Services\PedidosDeMovimiento;
use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Predio\Events\VehiculoUbicado;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Modules\Stock\Events\PiezaMovida;
use Illuminate\Support\Facades\DB;

/**
 * La orden va donde está el vehículo (§6.5): si lo mueven, las órdenes que nadie tomó y las consultas sin responder lo
 * siguen. Si llegó a donde se hace ese desarme, la orden que lo esperaba sale; si se fue de ahí, vuelve a esperarlo.
 * Del vehículo partido siguen a la parte donde está puesta la pieza (§6.4, D-281): mover el chasis no mueve las órdenes
 * de la cabina, y si la pieza se anota en la otra parte la orden se va con ella.
 */
final readonly class SeguirAlVehiculo
{
    private const array QUE_SIGUEN = [EstadoOrden::Pedida, EstadoOrden::EsperandoAuto, EstadoOrden::EsperandoAutorizacion];

    public function __construct(
        private Encaminamiento $encaminamiento,
        private HistoriaDeLaOrden $historia,
        private PedidosDeMovimiento $movimientos,
        private PiezasParaDesarmar $piezas,
    ) {}

    public function handle(VehiculoUbicado $evento): void
    {
        $this->seguir($evento->casoId, $evento->actorId, 'El vehículo cambió de lugar');
    }

    public function alMoverseLaPieza(PiezaMovida $evento): void
    {
        if ($evento->casoId !== null) {
            $this->seguir($evento->casoId, null, 'La pieza está en otra parte del vehículo');
        }
    }

    private function seguir(int $casoId, ?int $actorId, string $motivo): void
    {
        DB::transaction(function () use ($casoId, $actorId, $motivo): void {
            $this->consultas($casoId);

            $ordenes = OrdenDesarme::query()->where('caso_id', $casoId)
                ->whereIn('estado', array_map(static fn (EstadoOrden $e): string => $e->value, self::QUE_SIGUEN))
                ->lockForUpdate()->get();
            $piezas = $this->piezas->porIds(array_values($ordenes->pluck('pieza_id')->unique()->all()));
            $pedidos = [];

            foreach ($ordenes as $orden) {
                $estructuraId = ($piezas[$orden->pieza_id] ?? null)?->estructuraId;
                $ubicacionId = $this->encaminamiento->ubicacionDe($casoId, $estructuraId);
                if ($ubicacionId === null) {
                    continue;
                }
                // El pedido a las grúas de la parte que deja y el de la parte a la que pasa.
                $pedidos[$orden->area->value.':'.($orden->estructura_id ?? 0)] = [$orden->area, $orden->estructura_id];
                $pedidos[$orden->area->value.':'.($estructuraId ?? 0)] = [$orden->area, $estructuraId];

                $hacia = match (true) {
                    $orden->estado === EstadoOrden::EsperandoAutorizacion => EstadoOrden::EsperandoAutorizacion,
                    $this->encaminamiento->seDesarmaAhi($ubicacionId, $orden->area) => EstadoOrden::Pedida,
                    default => EstadoOrden::EsperandoAuto,
                };
                $lugar = ['ubicacion_id' => $ubicacionId, 'estructura_id' => $estructuraId];

                if ($hacia !== $orden->estado) {
                    $this->historia->pasar($orden, $hacia, $actorId, $lugar, $motivo);
                } elseif ($orden->ubicacion_id !== $ubicacionId || $orden->estructura_id !== $estructuraId) {
                    $orden->forceFill([...$lugar, 'updated_by' => $actorId])->save();
                }
            }

            foreach ($pedidos as [$area, $estructuraId]) {
                $this->movimientos->sincronizar($casoId, $area, $estructuraId, $actorId);
            }
        });
    }

    /** Las consultas sin responder van al buscador de donde está la pieza por la que se pregunta. */
    private function consultas(int $casoId): void
    {
        $consultas = ConsultaBuscador::query()->where('caso_id', $casoId)->where('estado', EstadoConsulta::Abierta->value)->lockForUpdate()->get();
        $piezas = $this->piezas->porIds(array_values($consultas->pluck('pieza_id')->filter()->unique()->all()));

        foreach ($consultas as $consulta) {
            $ubicacionId = $this->encaminamiento->ubicacionDe($casoId, ($piezas[$consulta->pieza_id] ?? null)?->estructuraId);
            if ($ubicacionId !== null && $consulta->ubicacion_id !== $ubicacionId) {
                $consulta->forceFill(['ubicacion_id' => $ubicacionId])->save();
            }
        }
    }
}
