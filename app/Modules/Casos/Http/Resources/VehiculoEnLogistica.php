<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Models\User;
use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Casos\Domain\Models\Caso;
use Illuminate\Http\Request;

/** Los datos del vehículo que van en la orden de traslado, en el remito y en la pantalla de logística. */
final class VehiculoEnLogistica
{
    /** @return array<string, mixed> */
    public static function de(Caso $caso): array
    {
        $v = $caso->vehiculo;

        return [
            'uuid' => $caso->uuid,
            'rp' => $caso->rp,
            'dominio' => $v?->dominio,
            'marca' => $v?->marca?->nombre,
            'modelo' => $v?->modelo?->nombre,
            'anio' => $v?->anio,
            'numero_chasis' => $v?->numero_chasis,
            'numero_motor' => $v?->numero_motor,
            'complicado' => $caso->complicado,
        ];
    }

    /** El costo del viaje lo ve quien ve los costos y quien lo carga: va impreso en el contenido del remito. */
    public static function veElCosto(Request $request): bool
    {
        $persona = $request->user();

        return $persona instanceof User
            && $persona->canAny([CasosPermiso::VerCostos->value, CasosPermiso::Trasladar->value, CasosPermiso::Logistica->value]);
    }
}
