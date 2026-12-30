<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Contracts\PiezasPedidasDelCaso;
use App\Modules\Predio\Contracts\DiferenciaDeRecepcion;
use App\Modules\Stock\Application\Data\NuevaPieza;
use App\Modules\Stock\Application\Data\RevisionDePieza;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\CatalogoPiezas;

/**
 * Al dar por recibido el vehículo, sus piezas quedan en el stock (§6.2): las que eligió administración, las
 * recuperables con documentación y las otras sin. Lo que el receptor vio queda confirmado; lo que falta o está
 * roto, descartado con su motivo; el resto, sugerido. El 08 se vende entero: no carga nada.
 * No carga dos veces: una pieza que el vehículo ya tiene en el stock (migrada, o de un reintento) se respeta.
 * La carga del arranque (vehículos que ya están en el predio) usa lo mismo, sin recepción y con sus propias piezas.
 */
final readonly class CargarPiezasDelVehiculoAction
{
    public function __construct(
        private CasoLookup $casos,
        private CasoBloqueos $bloqueos,
        private PiezasPedidasDelCaso $pedidas,
        private CatalogoPiezas $catalogo,
        private RegisterPiezaAction $registrar,
        private ConfirmarPiezasAction $revisar,
    ) {}

    /**
     * @param  string|null  $recepcionUuid  null en la carga del arranque, que no tiene recepción
     * @param  list<DiferenciaDeRecepcion>  $diferencias
     * @param  list<string>  $confirmadas  uuid del catálogo
     * @param  list<PiezaPedidaData>|null  $propuestas  las piezas a proponer; null = las que pidió administración
     * @return int cuántas piezas cargó
     */
    public function execute(
        int $casoId,
        ?string $recepcionUuid,
        array $diferencias,
        array $confirmadas,
        ?int $actorId,
        ?array $propuestas = null,
        OrigenPieza $origen = OrigenPieza::Recepcion,
    ): int {
        $caso = $this->casos->porId($casoId);
        if ($caso === null || $caso->rp === null || ! $this->bloqueos->seDesarma($casoId)) {
            return 0;
        }

        $pedidas = $propuestas ?? $this->pedidas->de($casoId);
        $catalogo = $this->catalogo->porUuids(array_map(fn (PiezaPedidaData $p): string => $p->piezaCatalogoUuid, $pedidas));
        $yaCargadas = Pieza::query()->where('caso_id', $casoId)->distinct()->pluck('pieza_catalogo_id')->all();
        if ($recepcionUuid !== null) {
            Pieza::query()->where('caso_id', $casoId)->where('origen', OrigenPieza::PlanillaEnte)->whereNull('recepcion_uuid')
                ->update(['recepcion_uuid' => $recepcionUuid]);
        }
        $marcadas = $this->porPieza($diferencias);
        $this->revisarLasQueYaEstaban($casoId, $marcadas, $confirmadas, $actorId);

        $cargadas = 0;
        foreach ($pedidas as $pedida) {
            $pieza = $catalogo[$pedida->piezaCatalogoUuid] ?? null;
            if ($pieza === null || in_array($pieza->id, $yaCargadas, true)) {
                continue;
            }

            $diferencia = $marcadas[$pieza->uuid] ?? null;
            [$confirmacion, $cantidad] = match (true) {
                $diferencia !== null && $diferencia->quedan === 0 => [ConfirmacionPieza::Descartada, 1],
                $diferencia !== null => [ConfirmacionPieza::Confirmada, $diferencia->quedan],
                in_array($pieza->uuid, $confirmadas, true) => [ConfirmacionPieza::Confirmada, 1],
                default => [ConfirmacionPieza::Sugerida, 1],
            };

            for ($i = 0; $i < $cantidad; $i++) {
                $this->registrar->execute(new NuevaPieza(
                    casoId: $casoId,
                    rp: $caso->rp,
                    piezaCatalogoId: $pieza->id,
                    conDocumentacion: $pedida->recuperable,
                    origen: $origen,
                    confirmacion: $confirmacion,
                    recepcionUuid: $recepcionUuid,
                    motivo: $diferencia === null ? null : $this->motivo($diferencia),
                ), $actorId);
                $cargadas++;
            }
        }

        return $cargadas;
    }

    /**
     * El motor del 04CAM (§6.1) y las piezas de la planilla del ente (§6.3) pueden entrar al stock antes de que llegue
     * el vehículo: lo que marca el receptor también vale para ellas. Lo que alguien ya revisó no se toca.
     *
     * @param  array<string, DiferenciaDeRecepcion>  $marcadas
     * @param  list<string>  $confirmadas
     */
    private function revisarLasQueYaEstaban(int $casoId, array $marcadas, array $confirmadas, ?int $actorId): void
    {
        $sugeridas = Pieza::query()->where(['caso_id' => $casoId, 'confirmacion' => ConfirmacionPieza::Sugerida])
            ->orderBy('id')->lockForUpdate()->get();
        $catalogo = $this->catalogo->porIds(array_values($sugeridas->pluck('pieza_catalogo_id')->unique()->all()));

        $revisiones = [];
        foreach ($sugeridas->groupBy('pieza_catalogo_id') as $catalogoId => $iguales) {
            $uuid = ($catalogo[$catalogoId] ?? null)?->uuid;
            $diferencia = $marcadas[$uuid] ?? null;
            if ($diferencia === null && ! in_array($uuid, $confirmadas, true)) {
                continue;
            }

            foreach ($iguales->values() as $orden => $pieza) {
                $esta = $diferencia === null || $orden < $diferencia->quedan;
                $revisiones[] = new RevisionDePieza(
                    $pieza->uuid,
                    $esta ? ConfirmacionPieza::Confirmada : ConfirmacionPieza::Descartada,
                    observacion: $diferencia === null ? null : $this->motivo($diferencia),
                );
            }
        }

        if ($revisiones !== []) {
            $this->revisar->execute($casoId, $revisiones, $actorId);
        }
    }

    /**
     * Si una pieza se marcó faltante y rota a la vez, vale la que deja menos buenas.
     *
     * @param  list<DiferenciaDeRecepcion>  $diferencias
     * @return array<string, DiferenciaDeRecepcion>
     */
    private function porPieza(array $diferencias): array
    {
        $porPieza = [];
        foreach ($diferencias as $diferencia) {
            $anterior = $porPieza[$diferencia->piezaCatalogoUuid] ?? null;
            if ($anterior === null || $diferencia->quedan < $anterior->quedan) {
                $porPieza[$diferencia->piezaCatalogoUuid] = $diferencia;
            }
        }

        return $porPieza;
    }

    private function motivo(DiferenciaDeRecepcion $diferencia): string
    {
        $motivo = $diferencia->tipo === 'falta' ? 'Faltaba al recibir el vehículo' : 'Estaba rota al recibir el vehículo';

        return mb_substr($diferencia->comentario === null ? $motivo : "{$motivo}: {$diferencia->comentario}", 0, 255);
    }
}
