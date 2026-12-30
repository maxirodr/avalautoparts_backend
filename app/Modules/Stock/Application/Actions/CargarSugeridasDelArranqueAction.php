<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Contracts\PiezasPedidasDelCaso;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\PiezaCatalogoData;
use App\Modules\Tramites\Contracts\TipoVehiculo;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Los vehículos que ya están en el predio sin stock cargado (§10, modelo de datos §16.2): sus piezas entran como
 * sugeridas, igual que en la recepción y con el mismo caso de uso, pero sin recepción. Si el caso tiene piezas pedidas
 * se usan esas; si no (lo normal en un caso migrado), las que el catálogo le propone según sea auto, camioneta o
 * camión, que es lo que el alta le ofrece a administración. Un vehículo que ya tiene su stock no recibe nada más, y
 * el 08, que se vende entero, tampoco (§6.2).
 */
final readonly class CargarSugeridasDelArranqueAction
{
    /** Lo que entra al stock antes de que se arme el del vehículo, y no lo cuenta como cargado (§6.1, §6.3). */
    private const array NO_CUENTAN_COMO_CARGADO = [OrigenPieza::Motor04cam, OrigenPieza::PlanillaEnte];

    /** Las piezas de estos casos salen sin documentación por su origen (§6.4); lo mismo que hace Casos al pedirlas. */
    private const array TIPOS_SIN_DOCUMENTACION = ['baja_04c', 'baja_04cam'];

    private const string ORIGEN_OFICIAL = 'oficial';

    public function __construct(
        private CasoLookup $casos,
        private CasoBloqueos $bloqueos,
        private PiezasPedidasDelCaso $pedidas,
        private CatalogoPiezas $catalogo,
        private CargarPiezasDelVehiculoAction $cargar,
    ) {}

    public function execute(int $casoId, ?int $actorId): int
    {
        $caso = $this->casos->porId($casoId) ?? throw new ReglaDeNegocioException('caso_inexistente', 'Ese vehículo no está cargado.');

        $yaTieneStock = Pieza::query()->where('caso_id', $casoId)
            ->whereNotIn('origen', array_map(static fn (OrigenPieza $o): string => $o->value, self::NO_CUENTAN_COMO_CARGADO))
            ->exists();
        if ($yaTieneStock || $caso->rp === null || ! $this->bloqueos->seDesarma($casoId)) {
            return 0;
        }

        return $this->cargar->execute($casoId, null, [], [], $actorId, $this->propuestas($caso), OrigenPieza::Migracion);
    }

    /** @return list<PiezaPedidaData> */
    private function propuestas(CasoResumen $caso): array
    {
        $pedidas = $this->pedidas->de($caso->id);
        if ($pedidas !== []) {
            return $pedidas;
        }

        $tipo = TipoVehiculo::tryFrom((string) $caso->tipoVehiculo)
            ?? throw new ReglaDeNegocioException('falta_tipo_vehiculo', "Al RP {$caso->rp} le falta si es auto, camioneta o camión: de eso depende qué piezas le corresponden.");
        $sinDocumentacion = in_array($caso->tipoCaso, self::TIPOS_SIN_DOCUMENTACION, true);

        return array_map(static fn (PiezaCatalogoData $p): PiezaPedidaData => new PiezaPedidaData(
            $p->uuid,
            ! $sinDocumentacion && $p->origen === self::ORIGEN_OFICIAL,
        ), $this->catalogo->paraTipoVehiculo($tipo));
    }
}
