<?php

declare(strict_types=1);

use App\Modules\Predio\Application\Actions\UbicarVehiculoAction;
use App\Modules\Predio\Application\Data\LugarElegido;
use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\Zona;
use App\Shared\Exceptions\ReglaDeNegocioException;

/** Helpers de Predio y Stock para los tests. Datos ficticios. */
function sectorDePrueba(string $letra = 'A', ?int $numero = 1, ?int $tope = 2, int $topeZona = 10, string $predio = 'La Loma', bool $provisorio = false): Sector
{
    $zona = Zona::query()->firstOrCreate(
        ['ubicacion_id' => ubicacion($predio)->id, 'letra' => $letra],
        ['tope' => $topeZona, 'activo' => true],
    );

    return Sector::query()->create([
        'zona_id' => $zona->id, 'numero' => $numero, 'tope' => $tope, 'activo' => true,
        'es_provisorio' => $provisorio, 'nombre' => $provisorio ? 'Descarga' : null,
    ]);
}

function ubicarVehiculo(int $casoId, Sector $sector, ?string $uuid = null, bool $respetarTope = true, MotivoUbicacion $motivo = MotivoUbicacion::Recepcion): LugarElegido
{
    return app(UbicarVehiculoAction::class)->execute($casoId, $sector->id, $motivo, null, $uuid, $respetarTope);
}

/** El código de la regla de negocio que frenó la acción, o null si pasó. */
function reglaViolada(Closure $accion): ?string
{
    try {
        $accion();
    } catch (ReglaDeNegocioException $e) {
        return $e->regla;
    }

    return null;
}
