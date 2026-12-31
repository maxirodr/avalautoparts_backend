<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Contracts\PiezasPedidasDelCaso;
use App\Modules\Stock\Application\Data\NuevaPieza;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\PiezaCatalogoData;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * El alta de una pieza en el depósito (§6.4): la misma pantalla para las dos poblaciones. Se elige el vehículo y la
 * pieza del catálogo, se le pone el estado y, si se quiere, su estantería. Es con documentación si administración la
 * pidió como recuperable para ese vehículo (la oblea la trae después la planilla del ente); si no, se identifica por el
 * RP del vehículo del que salió. Repetir la misma alta (mismo `uuid`) devuelve la que ya estaba. La pieza con
 * documentación que el vehículo ya tiene en el stock no se carga otra vez: es la del lote, y lleva una sola oblea (DN-90).
 */
final readonly class AltaDePiezaEnDepositoAction
{
    public function __construct(
        private GuardarEstanteriaAction $depositos,
        private CasoBloqueos $bloqueos,
        private PiezasPedidasDelCaso $pedidas,
        private RegisterPiezaAction $registrar,
    ) {}

    public function execute(
        string $uuid,
        int $depositoId,
        CasoResumen $caso,
        PiezaCatalogoData $catalogo,
        EstadoConservacion $estado,
        ?string $observacion,
        ?Estanteria $estanteria,
        int $actorId,
    ): Pieza {
        $existente = Pieza::query()->where('uuid', $uuid)->first();
        if ($existente !== null) {
            return $existente;
        }

        $this->depositos->verificarDeposito($depositoId);
        if ($caso->rp === null) {
            throw new ReglaDeNegocioException('pieza_sin_rp', 'El vehículo todavía no tiene RP: la pieza no se puede identificar.');
        }
        if (! $this->bloqueos->seDesarma($caso->id) || $this->bloqueos->estaComplicado($caso->id) || $this->bloqueos->estaAnulado($caso->id)) {
            throw new ReglaDeNegocioException('vehiculo_no_se_desarma', 'Ese vehículo no se desarma (Caso Complicado, anulado o 08).');
        }
        if ($estanteria !== null && ($estanteria->ubicacion_id !== $depositoId || ! $estanteria->activo)) {
            throw new ReglaDeNegocioException('estanteria_de_otro_deposito', 'Esa estantería no está en uso en este depósito.');
        }

        $recuperable = $this->esRecuperable($caso->id, $catalogo->uuid);

        return DB::transaction(function () use ($uuid, $depositoId, $caso, $catalogo, $estado, $observacion, $estanteria, $actorId, $recuperable): Pieza {
            $yaEsta = $recuperable && Pieza::query()->where(['caso_id' => $caso->id, 'pieza_catalogo_id' => $catalogo->id, 'con_documentacion' => true])
                ->where('confirmacion', '!=', ConfirmacionPieza::Descartada)->lockForUpdate()->exists();
            if ($yaEsta) {
                throw new ReglaDeNegocioException('pieza_ya_en_stock', 'Ese vehículo ya tiene esa pieza con documentación en el stock: recibila desde su lote.');
            }

            $pieza = $this->registrar->execute(new NuevaPieza(
                casoId: $caso->id,
                rp: $caso->rp,
                piezaCatalogoId: $catalogo->id,
                conDocumentacion: $recuperable,
                origen: OrigenPieza::AltaManual,
                confirmacion: ConfirmacionPieza::Confirmada,
                situacion: $estanteria === null ? SituacionPieza::Desarmada : SituacionPieza::EnEstanteria,
                estanteriaId: $estanteria?->id,
                ubicacionId: $depositoId,
                estadoConservacion: $estado,
                observacion: $observacion,
                uuid: $uuid,
                motivo: 'Alta en el depósito',
            ), $actorId);
            $pieza->forceFill(['recibida_at' => CarbonImmutable::now(), 'recibida_por' => $actorId])->save();

            return $pieza;
        });
    }

    /** Con documentación si administración la pidió como recuperable para ese vehículo (§6.2, §6.4). */
    public function esRecuperable(int $casoId, string $catalogoUuid): bool
    {
        return collect($this->pedidas->de($casoId))
            ->contains(static fn (PiezaPedidaData $p): bool => $p->piezaCatalogoUuid === $catalogoUuid && $p->recuperable);
    }
}
