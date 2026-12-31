<?php

declare(strict_types=1);

namespace App\Modules\Predio\Infrastructure;

use App\Modules\Casos\Contracts\LugaresDeLaBandeja;
use App\Modules\Predio\Contracts\UbicacionActual;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\UbicacionResumen;
use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;

final readonly class LugaresParaLaBandeja implements LugaresDeLaBandeja
{
    public function __construct(
        private UbicacionDeVehiculos $vehiculos,
        private Ubicaciones $ubicaciones,
    ) {}

    public function etiquetas(array $casoIds): array
    {
        return array_map(static fn (UbicacionActual $u): string => $u->etiqueta, $this->vehiculos->actuales($casoIds));
    }

    public function nombres(array $ubicacionUuids): array
    {
        return $ubicacionUuids === [] ? [] : Ubicacion::query()->whereIn('uuid', $ubicacionUuids)->pluck('nombre', 'uuid')
            ->map(static fn (mixed $nombre): string => (string) $nombre)->all();
    }

    public function predios(): array
    {
        $casos = [];
        // El vehículo partido figura donde esté cada una de sus partes (§6.4), una sola vez por predio.
        UbicacionVehiculo::query()->vigentes()->whereNotNull('ubicacion_id')->get(['id', 'caso_id', 'ubicacion_id'])
            ->each(static function (UbicacionVehiculo $u) use (&$casos): void {
                $casos[(int) $u->ubicacion_id][$u->caso_id] = $u->caso_id;
            });

        return array_map(static fn (UbicacionResumen $u): array => [
            'uuid' => $u->uuid, 'nombre' => $u->nombre, 'casos' => array_values($casos[$u->id] ?? []),
        ], $this->ubicaciones->propiasActivas());
    }
}
