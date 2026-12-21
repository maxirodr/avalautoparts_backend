<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Listeners;

use App\Modules\Casos\Events\CasoEstadoCambiado;
use App\Modules\Casos\Events\TramoIniciado;
use App\Modules\Predio\Events\VehiculoIdentificado;
use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Tramites\Domain\Models\Tramite;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Dónde está el vehículo, copiado en su trámite para armar las colas de la bandeja (§6.3) sin preguntarle a otros
 * módulos. Después del commit: el "por identificar" se completa en la misma transacción en que nace su trámite.
 */
final class SeguirAlVehiculo
{
    public function handle(TramoIniciado|VehiculoRecibido|VehiculoIdentificado|CasoEstadoCambiado $evento): void
    {
        [$columna, $valor] = match (true) {
            $evento instanceof TramoIniciado => ['en_camino_at', $evento->salidaAt->utc()],
            $evento instanceof CasoEstadoCambiado => ['caso_anulado_at', $evento->estadoHacia === 'anulado' ? CarbonImmutable::now() : null],
            default => ['vehiculo_recibido_at', CarbonImmutable::now()],
        };

        DB::afterCommit(static function () use ($evento, $columna, $valor): void {
            Tramite::query()->where('caso_id', $evento->casoId)
                ->when($valor !== null, static fn ($q) => $q->whereNull($columna))
                ->update([$columna => $valor]);
        });
    }
}
