<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Modules\Ordenes\Domain\Enums\AreaDesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoEnvioADesarme;
use App\Modules\Ordenes\Domain\Models\EnvioADesarme;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Mantiene al día los vehículos mandados al desarme de interior (§6.1): se cumplen solos cuando el vehículo —o la parte—
 * queda donde se hace ese desarme, y dejan de hacer falta si se decide compactarlo. Cada cambio vuelve a mirar el
 * pedido a las grúas, que es uno solo por vehículo y destino (§6.5).
 */
final readonly class EnviosADesarme
{
    public function __construct(
        private Encaminamiento $encaminamiento,
        private PedidosDeMovimiento $movimientos,
    ) {}

    /** El vehículo cambió de lugar: lo que ya llegó queda cumplido. Llamarlo de más no hace nada. */
    public function alMoverse(int $casoId, ?int $actorId): void
    {
        DB::transaction(function () use ($casoId, $actorId): void {
            foreach ($this->pendientes($casoId) as $envio) {
                $ubicacionId = $this->encaminamiento->ubicacionDe($casoId, $envio->estructura_id);
                if ($ubicacionId !== null && $this->encaminamiento->seDesarmaAhi($ubicacionId, AreaDesarme::Interior)) {
                    $this->cerrar($envio, EstadoEnvioADesarme::Cumplido, $ubicacionId, $actorId);
                }
            }
        });
    }

    /** Se decidió compactarlo (entero, o esa parte): ya no hay que llevarlo a desarmar. */
    public function yaNoHaceFalta(int $casoId, ?int $estructuraId, ?int $actorId): void
    {
        DB::transaction(function () use ($casoId, $estructuraId, $actorId): void {
            foreach ($this->pendientes($casoId) as $envio) {
                if ($estructuraId === null || $envio->estructura_id === $estructuraId) {
                    $this->cerrar($envio, EstadoEnvioADesarme::Cancelado, null, $actorId);
                }
            }
        });
    }

    /** @return iterable<EnvioADesarme> */
    private function pendientes(int $casoId): iterable
    {
        return EnvioADesarme::query()->where('caso_id', $casoId)->where('estado', EstadoEnvioADesarme::Pendiente->value)
            ->orderBy('id')->lockForUpdate()->get();
    }

    private function cerrar(EnvioADesarme $envio, EstadoEnvioADesarme $estado, ?int $destinoId, ?int $actorId): void
    {
        $envio->forceFill([
            'estado' => $estado,
            'destino_ubicacion_id' => $destinoId,
            'cerrado_at' => CarbonImmutable::now(),
            'cerrado_por' => $actorId,
        ])->save();
        $this->movimientos->sincronizar($envio->caso_id, AreaDesarme::Interior, $envio->estructura_id, $actorId);
    }
}
