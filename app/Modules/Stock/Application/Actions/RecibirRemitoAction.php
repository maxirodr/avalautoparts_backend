<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Application\Services\LugarDePieza;
use App\Modules\Stock\Domain\Enums\EstadoRemito;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\OrigenFaltante;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\RemitoInterno;
use App\Modules\Stock\Domain\Models\RemitoInternoLinea;
use App\Modules\Stock\Events\PiezaMovida;
use App\Modules\Stock\Events\PiezaRecibidaEnDestino;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * En destino se confirma pieza por pieza (§6.4): lo que llegó queda en ese lugar; lo que no llegó queda como diferencia
 * en el control de faltantes, con su motivo y quién lo cargó. Se confirma todo el remito de una vez.
 */
final readonly class RecibirRemitoAction
{
    public function __construct(
        private RegistrarFaltanteAction $faltantes,
        private LugarDePieza $lugares,
        private HistorialDePieza $historial,
    ) {}

    /** @param  array<string, string|null>  $lineas  pieza_uuid → null si llegó, o el motivo si no llegó */
    public function execute(RemitoInterno $remito, array $lineas, int $actorId): RemitoInterno
    {
        return DB::transaction(function () use ($remito, $lineas, $actorId): RemitoInterno {
            $remito = RemitoInterno::query()->whereKey($remito->id)->lockForUpdate()->sole();
            if ($remito->estado === EstadoRemito::Armado) {
                throw new ReglaDeNegocioException('remito_no_esta_viajando', 'El remito todavía no salió.');
            }

            $renglones = RemitoInternoLinea::query()->with('pieza')->where('remito_interno_id', $remito->id)->orderBy('id')->lockForUpdate()->get();
            $uuids = $renglones->map(fn (RemitoInternoLinea $l): string => $l->pieza->uuid)->sort()->values()->all();
            $pedidas = array_keys($lineas);
            sort($pedidas);
            if ($uuids !== $pedidas) {
                throw new ReglaDeNegocioException('faltan_piezas_por_confirmar', 'Confirmá cada pieza del remito: si llegó o no llegó.');
            }
            if ($remito->estado !== EstadoRemito::Despachado) {
                return $this->yaRecibido($remito, $renglones, $lineas);
            }

            $diferencias = 0;
            foreach ($renglones as $renglon) {
                $motivo = $lineas[$renglon->pieza->uuid];
                $motivo === null ? $this->llego($renglon, $remito, $actorId) : $this->noLlego($renglon, $remito, $motivo, $actorId);
                $diferencias += $motivo === null ? 0 : 1;
            }

            $remito->forceFill([
                'estado' => $diferencias === 0 ? EstadoRemito::Recibido : EstadoRemito::ConDiferencias,
                'recibido_at' => CarbonImmutable::now(),
                'recibido_por' => $actorId,
                'updated_by' => $actorId,
            ])->save();

            return $remito;
        });
    }

    /**
     * Repetir la misma confirmación no hace nada; una distinta sobre un remito ya recibido se rechaza.
     *
     * @param  Collection<int, RemitoInternoLinea>  $renglones
     * @param  array<string, string|null>  $lineas
     */
    private function yaRecibido(RemitoInterno $remito, Collection $renglones, array $lineas): RemitoInterno
    {
        foreach ($renglones as $renglon) {
            if (($lineas[$renglon->pieza->uuid] === null) !== ($renglon->recibida === true)) {
                throw new ReglaDeNegocioException('remito_ya_recibido', "El remito {$remito->etiqueta()} ya se recibió.");
            }
        }

        return $remito;
    }

    private function llego(RemitoInternoLinea $renglon, RemitoInterno $remito, int $actorId): void
    {
        $pieza = Pieza::query()->whereKey($renglon->pieza_id)->lockForUpdate()->sole();
        $ahora = CarbonImmutable::now();
        $pieza->forceFill([
            'situacion' => SituacionPieza::Desarmada,
            'ubicacion_id' => $remito->destino_ubicacion_id,
            'recibida_at' => $ahora,
            'recibida_por' => $actorId,
            'updated_by' => $actorId,
        ])->save();
        $renglon->forceFill(['recibida' => true])->save();
        $this->historial->anotar($pieza, MaquinaPieza::Situacion, SituacionPieza::EnTransito->value, SituacionPieza::Desarmada->value, $actorId,
            "Llegó a {$this->lugares->nombre($remito->destino_ubicacion_id)} con el remito {$remito->etiqueta()}", 'remito_interno', $remito->uuid);
        event(new PiezaMovida($pieza->id, $pieza->caso_id));
        event(new PiezaRecibidaEnDestino($pieza->uuid, $pieza->caso_id, $remito->destino_ubicacion_id, $remito->uuid));
    }

    private function noLlego(RemitoInternoLinea $renglon, RemitoInterno $remito, string $motivo, int $actorId): void
    {
        $renglon->forceFill(['recibida' => false, 'diferencia_motivo' => mb_substr($motivo, 0, 255)])->save();
        $this->faltantes->registrar(
            pieza: $renglon->pieza,
            origen: OrigenFaltante::Remito,
            motivo: mb_substr("No llegó con el remito {$remito->etiqueta()}: {$motivo}", 0, 255),
            elSistemaDecia: mb_substr("Viajando a {$this->lugares->nombre($remito->destino_ubicacion_id)} ({$remito->etiqueta()})", 0, 160),
            actorId: $actorId,
            remitoId: $remito->id,
        );
    }
}
