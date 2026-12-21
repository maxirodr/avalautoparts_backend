<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Stock\Application\Data\NuevaPieza;
use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * La pieza figura en la planilla del ente (§6.3, primer momento): queda con documentación y autorizada, o habilitada
 * si el trámite ya está finalizado. Si el vehículo no la tenía propuesta, se crea a confirmar. No toca si está
 * confirmada o descartada: eso lo dice quien la vio.
 */
final readonly class AutorizarPiezaAction
{
    public function __construct(
        private CasoLookup $casos,
        private RegisterPiezaAction $registrar,
        private HistorialDePieza $historial,
    ) {}

    public function execute(int $casoId, int $piezaCatalogoId, ?int $piezaDeLaOblea, bool $tramiteFinalizado, ?int $actorId): Pieza
    {
        return DB::transaction(function () use ($casoId, $piezaCatalogoId, $piezaDeLaOblea, $tramiteFinalizado, $actorId): Pieza {
            $pieza = $this->laDelVehiculo($casoId, $piezaCatalogoId, $piezaDeLaOblea) ?? $this->nueva($casoId, $piezaCatalogoId, $actorId);

            $desde = $pieza->habilitacion;
            $hacia = $tramiteFinalizado || $desde === HabilitacionPieza::Habilitada ? HabilitacionPieza::Habilitada : HabilitacionPieza::Autorizada;

            if ($desde !== $hacia || ! $pieza->con_documentacion) {
                $pieza->forceFill(['con_documentacion' => true, 'habilitacion' => $hacia, 'updated_by' => $actorId])->save();
                $this->historial->anotar($pieza, MaquinaPieza::Habilitacion, $desde->value, $hacia->value, $actorId, 'Figura en la planilla del ente');
            }

            return $pieza;
        });
    }

    /** Si hay varias iguales: la que ya tiene esa oblea, después las con documentación, y al final las descartadas. */
    private function laDelVehiculo(int $casoId, int $piezaCatalogoId, ?int $piezaDeLaOblea): ?Pieza
    {
        $piezas = Pieza::query()->where('caso_id', $casoId)->where('pieza_catalogo_id', $piezaCatalogoId)
            ->orderBy('id')->lockForUpdate()->get();

        if ($piezaDeLaOblea !== null) {
            return $piezas->firstWhere('id', $piezaDeLaOblea)
                ?? throw new ReglaDeNegocioException('oblea_no_disponible', 'Esa oblea ya es de otra pieza, y eso no se cambia.');
        }

        return $piezas->sortBy(static fn (Pieza $p): array => [
            $p->confirmacion === ConfirmacionPieza::Descartada ? 1 : 0,
            $p->con_documentacion ? 0 : 1,
            $p->id,
        ])->first();
    }

    private function nueva(int $casoId, int $piezaCatalogoId, ?int $actorId): Pieza
    {
        return $this->registrar->execute(new NuevaPieza(
            casoId: $casoId,
            rp: $this->casos->porId($casoId)?->rp,
            piezaCatalogoId: $piezaCatalogoId,
            conDocumentacion: true,
            origen: OrigenPieza::PlanillaEnte,
        ), $actorId);
    }
}
