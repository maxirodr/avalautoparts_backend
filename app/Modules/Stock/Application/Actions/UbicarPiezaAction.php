<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Contracts\StockParametro;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Events\PiezaMovida;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Parametros\Parametros;
use Illuminate\Support\Facades\DB;

/**
 * Le da a la pieza su lugar en una estantería del depósito donde está (§6.4), con el estado con el que se la stockea.
 * La capacidad de la estantería informa los lugares libres y no limita (E1-STK-05). Una pieza con la oblea perdida
 * no va a estantería, salvo que el cliente lo habilite (§6.3, DM-17).
 */
final readonly class UbicarPiezaAction
{
    public function __construct(
        private HistorialDePieza $historial,
        private Parametros $parametros,
    ) {}

    public function execute(Pieza $pieza, Estanteria $estanteria, ?EstadoConservacion $estado, ?string $observacion, int $actorId): Pieza
    {
        return DB::transaction(function () use ($pieza, $estanteria, $estado, $observacion, $actorId): Pieza {
            $pieza = Pieza::query()->whereKey($pieza->id)->lockForUpdate()->sole();
            $this->controlar($pieza, $estanteria);

            $desde = $pieza->situacion;
            $estanteriaDesde = $pieza->estanteria_id;
            $pieza->forceFill([
                'situacion' => SituacionPieza::EnEstanteria,
                'estanteria_id' => $estanteria->id,
                'ubicacion_id' => $estanteria->ubicacion_id,
                'estado_conservacion' => $estado ?? $pieza->estado_conservacion,
                'observacion' => $observacion ?? $pieza->observacion,
                'updated_by' => $actorId,
            ])->save();

            if ($estanteriaDesde !== $estanteria->id) {
                $this->historial->anotar($pieza, MaquinaPieza::Situacion, $desde->value, SituacionPieza::EnEstanteria->value, $actorId,
                    "Ubicada en {$estanteria->nombre}", estanteriaDesdeId: $estanteriaDesde, estanteriaHaciaId: $estanteria->id);
            }
            if ($estado !== null) {
                $this->historial->anotar($pieza, MaquinaPieza::Conservacion, null, $estado->value, $actorId, $observacion);
            }
            event(new PiezaMovida($pieza->id, $pieza->caso_id));

            return $pieza;
        });
    }

    private function controlar(Pieza $pieza, Estanteria $estanteria): void
    {
        if (! $estanteria->activo) {
            throw new ReglaDeNegocioException('estanteria_fuera_de_uso', 'Esa estantería no está en uso.');
        }
        if ($pieza->estado_comercial === EstadoComercialPieza::Vendida) {
            throw new ReglaDeNegocioException('pieza_no_se_ubica', 'La pieza ya se vendió.');
        }
        if ($pieza->situacion === SituacionPieza::Puesta || ($pieza->situacion === SituacionPieza::Desarmada && $pieza->recibida_at === null)) {
            throw new ReglaDeNegocioException('pieza_sin_recibir', 'Primero recibí la pieza en el depósito.');
        }
        $enEsteDeposito = in_array($pieza->situacion, [SituacionPieza::Desarmada, SituacionPieza::EnEstanteria], true)
            && $pieza->ubicacion_id === $estanteria->ubicacion_id;
        if (! $enEsteDeposito) {
            throw new ReglaDeNegocioException('pieza_en_otro_lugar', 'La pieza no está en este depósito: se mueve con un remito.');
        }
        if ($pieza->solo_venta_directa && ! $this->parametros->booleano(StockParametro::ObleaPerdidaPermiteEstanteria)) {
            throw new ReglaDeNegocioException('oblea_perdida_no_va_a_estanteria', 'La oblea de esta pieza se perdió: no va a estantería y queda solo para venta directa.');
        }
    }
}
