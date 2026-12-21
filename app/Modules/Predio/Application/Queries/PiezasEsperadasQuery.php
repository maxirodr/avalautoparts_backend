<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Queries;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Contracts\PiezasPedidasDelCaso;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Lo que la pantalla da por presente (§6.2): las piezas que administración eligió para ese vehículo.
 * El receptor marca solo las diferencias. Un 08 no lleva piezas.
 */
final readonly class PiezasEsperadasQuery
{
    public function __construct(
        private CasoLookup $casos,
        private CasoBloqueos $bloqueos,
        private PiezasPedidasDelCaso $pedidas,
        private CatalogoPiezas $catalogo,
    ) {}

    /** @return list<array{uuid: string, descripcion: string, con_documentacion: bool}> */
    public function de(string $casoUuid): array
    {
        $caso = $this->casos->porUuid($casoUuid);
        if ($caso === null) {
            throw new ReglaDeNegocioException('caso_no_disponible', 'Ese caso ya no está disponible. Buscá el vehículo de nuevo.');
        }

        if ($caso->rp === null || ! $this->bloqueos->seDesarma($caso->id)) {
            return [];
        }

        $pedidas = $this->pedidas->de($caso->id);
        $catalogo = $this->catalogo->porUuids(array_map(fn (PiezaPedidaData $p): string => $p->piezaCatalogoUuid, $pedidas));

        // El motor del 04CAM ya está en el stock desde que se cargó el caso: también se marca si falta (§6.1).
        $motor = $caso->tipoCaso === CatalogoPiezas::TIPO_DE_CASO_CON_MOTOR_PROPIO ? $this->catalogo->porCodigoOficial(CatalogoPiezas::CODIGO_MOTOR) : null;
        $piezas = $motor === null ? [] : [['uuid' => $motor->uuid, 'descripcion' => $motor->descripcion, 'con_documentacion' => true]];
        foreach ($pedidas as $pedida) {
            $pieza = $catalogo[$pedida->piezaCatalogoUuid] ?? null;
            if ($pieza !== null && $pieza->uuid !== $motor?->uuid) {
                $piezas[] = ['uuid' => $pieza->uuid, 'descripcion' => $pieza->descripcion, 'con_documentacion' => $pedida->recuperable];
            }
        }

        return $piezas;
    }
}
