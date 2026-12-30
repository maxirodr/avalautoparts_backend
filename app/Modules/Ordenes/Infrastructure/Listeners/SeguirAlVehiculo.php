<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Listeners;

use App\Modules\Ordenes\Application\Services\Encaminamiento;
use App\Modules\Ordenes\Application\Services\HistoriaDeLaOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Events\VehiculoUbicado;

/**
 * La orden va donde está el vehículo (§6.5): si lo mueven, las órdenes que nadie tomó y las consultas sin responder lo
 * siguen. Si llegó a donde se hace ese desarme, la orden que lo esperaba sale; si se fue de ahí, vuelve a esperarlo.
 */
final readonly class SeguirAlVehiculo
{
    public function __construct(
        private UbicacionDeVehiculos $ubicaciones,
        private Encaminamiento $encaminamiento,
        private HistoriaDeLaOrden $historia,
    ) {}

    public function handle(VehiculoUbicado $evento): void
    {
        $ubicacionId = $this->ubicaciones->actual($evento->casoId)?->ubicacionId;
        if ($ubicacionId === null) {
            return;
        }

        ConsultaBuscador::query()->where('caso_id', $evento->casoId)->where('estado', EstadoConsulta::Abierta->value)
            ->where('ubicacion_id', '<>', $ubicacionId)->update(['ubicacion_id' => $ubicacionId, 'updated_at' => now()]);

        $ordenes = OrdenDesarme::query()->where('caso_id', $evento->casoId)
            ->whereIn('estado', [EstadoOrden::Pedida->value, EstadoOrden::EsperandoAuto->value, EstadoOrden::EsperandoAutorizacion->value])
            ->lockForUpdate()->get();

        foreach ($ordenes as $orden) {
            $hacia = match (true) {
                $orden->estado === EstadoOrden::EsperandoAutorizacion => EstadoOrden::EsperandoAutorizacion,
                $this->encaminamiento->seDesarmaAhi($ubicacionId, $orden->area) => EstadoOrden::Pedida,
                default => EstadoOrden::EsperandoAuto,
            };

            if ($hacia === $orden->estado) {
                if ($orden->ubicacion_id !== $ubicacionId) {
                    $orden->forceFill(['ubicacion_id' => $ubicacionId, 'updated_by' => $evento->actorId])->save();
                }

                continue;
            }

            $this->historia->pasar($orden, $hacia, $evento->actorId, ['ubicacion_id' => $ubicacionId], 'El vehículo cambió de lugar');
        }
    }
}
