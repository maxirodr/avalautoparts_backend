<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Queries;

use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\UbicacionResumen;
use Illuminate\Support\Facades\DB;

/**
 * Dónde puede decir que está trabajando una persona: las sucursales que tiene asignadas
 * (`user_ubicacion`, "quién tiene qué rol y en qué sucursal", C.11) o, si todavía no tiene ninguna,
 * cualquiera de las ubicaciones propias activas.
 */
final readonly class SucursalesPermitidas
{
    public function __construct(private Ubicaciones $ubicaciones) {}

    /** @return list<UbicacionResumen> */
    public function de(int $userId): array
    {
        $todas = $this->ubicaciones->propiasActivas();
        $asignadas = DB::table('user_ubicacion')->where('user_id', $userId)->pluck('ubicacion_id')->map(fn (mixed $id): int => (int) $id)->all();

        if ($asignadas === []) {
            return $todas;
        }

        return array_values(array_filter($todas, fn (UbicacionResumen $u): bool => in_array($u->id, $asignadas, true)));
    }

    public function permitida(int $userId, string $ubicacionUuid): ?UbicacionResumen
    {
        foreach ($this->de($userId) as $ubicacion) {
            if ($ubicacion->uuid === $ubicacionUuid) {
                return $ubicacion;
            }
        }

        return null;
    }
}
