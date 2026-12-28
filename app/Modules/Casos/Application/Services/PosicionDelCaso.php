<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Domain\Models\Caso;

/**
 * Dónde está parado el vehículo y desde cuándo, según sus traslados (§6.1). Antes del primer traslado, el lugar que se
 * cargó en el alta, sin fecha: el sistema no sabe desde cuándo está ahí. Una vez recibido en un predio propio, la
 * posición exacta la tiene Predio.
 */
final class PosicionDelCaso
{
    /** @return array{en_viaje: bool, ubicacion: string|null, origen: string|null, destino: string|null, desde: string|null}|null */
    public static function de(Caso $caso): ?array
    {
        $tramo = $caso->tramos->last(static fn ($t): bool => $t->salida_at !== null);

        if ($tramo === null) {
            $lugar = $caso->tramos->first()->origen_ubicacion_uuid ?? $caso->ubicacion_inicial_uuid;

            return $lugar === null ? null : self::parado($lugar, null);
        }

        return $tramo->llegada_at !== null
            ? self::parado($tramo->destino_ubicacion_uuid, $tramo->llegada_at->toIso8601String())
            : [
                'en_viaje' => true,
                'ubicacion' => null,
                'origen' => $tramo->origen_ubicacion_uuid,
                'destino' => $tramo->destino_ubicacion_uuid,
                'desde' => $tramo->salida_at?->toIso8601String(),
            ];
    }

    /** @return array{en_viaje: bool, ubicacion: string|null, origen: string|null, destino: string|null, desde: string|null} */
    private static function parado(string $ubicacion, ?string $desde): array
    {
        return ['en_viaje' => false, 'ubicacion' => $ubicacion, 'origen' => null, 'destino' => null, 'desde' => $desde];
    }
}
