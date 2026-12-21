<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\Variante08;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\PiezaPedida;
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
    casoConId($casoId);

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

/** Un caso con ese id (el que ya existe, o uno nuevo con su vehículo). Con RP inventado, salvo que esté por identificar. */
function casoConId(
    int $id,
    ?int $rp = null,
    ?string $dominio = null,
    ?string $chasis = null,
    string $tipoCaso = 'baja_04d',
    string $estado = 'activo',
    bool $complicado = false,
): Caso {
    $existente = Caso::query()->find($id);
    if ($existente !== null) {
        return $existente;
    }

    $caso = (new Caso)->forceFill([
        'id' => $id,
        'rp' => $rp ?? 900000 + $id,
        'tipo_caso' => $tipoCaso,
        'variante_08' => $tipoCaso === 'formulario_08' ? Variante08::RecuperoRobo : null,
        'estado' => CasoEstado::from($estado),
        'estado_desde_at' => now(),
        'estado_pago' => EstadoPago::SeAdeuda,
        'complicado' => $complicado,
        'anulado_at' => $estado === 'anulado' ? now() : null,
        'anulado_motivo' => $estado === 'anulado' ? 'La compañía anuló la asignación' : null,
    ]);
    $caso->save();
    $caso->vehiculo()->create(['dominio' => $dominio, 'numero_chasis' => $chasis, 'anio' => 2015]);

    return $caso;
}

/** Lo que administración pidió para ese caso (§6.2). */
function pedirPieza(int $casoId, string $piezaCatalogoUuid, bool $recuperable = true): void
{
    PiezaPedida::query()->create(['caso_id' => $casoId, 'pieza_catalogo_uuid' => $piezaCatalogoUuid, 'recuperable' => $recuperable]);
}
