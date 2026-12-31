<?php

declare(strict_types=1);

namespace Tests\Modules\Stock\Support;

use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Stock\Application\Actions\PartirVehiculoAction;
use App\Modules\Stock\Domain\Enums\TipoEstructura;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;
use Illuminate\Support\Facades\DB;

/** Vehículos ficticios para partir en chasis y cabina, recibidos en un sector del predio. */
final class Partidos
{
    /** Un vehículo de ese tipo (auto, camioneta, camion) parado en un sector. */
    public static function vehiculo(int $casoId, ?string $tipo, Sector $sector): Caso
    {
        $caso = casoConId($casoId);
        $caso->vehiculo()->update(['tipo_vehiculo' => $tipo]);
        ubicarVehiculo($casoId, $sector);

        return $caso;
    }

    /** @param  list<string>  $piezasDeCabina */
    public static function partir(int $casoId, array $piezasDeCabina = []): void
    {
        app(PartirVehiculoAction::class)->execute($casoId, $piezasDeCabina, usuarioConPermisos([])->id);
    }

    public static function parte(int $casoId, TipoEstructura $tipo): EstructuraVehiculo
    {
        return EstructuraVehiculo::query()->where(['caso_id' => $casoId, 'tipo' => $tipo])->firstOrFail();
    }

    /** Un lugar del depósito donde entra un chasis o una cabina. */
    public static function lugarDelDeposito(string $ubicacion = 'Ruta', string $nombre = 'Lugar 1', ?int $capacidad = null): Estanteria
    {
        $lugar = ubicacion($ubicacion);
        DB::table('ubicaciones_funciones')->insertOrIgnore(['ubicacion_id' => $lugar->id, 'funcion' => 'guarda_autopartes']);

        return Estanteria::query()->create(['ubicacion_id' => $lugar->id, 'nombre' => $nombre, 'tipo' => 'sector_deposito', 'capacidad' => $capacidad, 'activo' => true]);
    }
}
