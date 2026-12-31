<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Contracts\StockParametro;
use App\Modules\Stock\Domain\Enums\EstadoFaltante;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\OrigenAjusteStock;
use App\Modules\Stock\Domain\Enums\OrigenFaltante;
use App\Modules\Stock\Domain\Enums\ResolucionFaltante;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Enums\TipoAjusteStock;
use App\Modules\Stock\Domain\Models\AjusteStock;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Faltante;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\RemitoInterno;
use App\Modules\Stock\Events\PiezaMovida;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Parametros\Parametros;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Supervisión resuelve la diferencia (§6.4, H-SUP-19): corrige la ubicación, da la pieza de baja del stock o deja dicho
 * que apareció. Se aplica en el momento, con quién y cuándo; de arranque solo el ajuste que nace del rechazo de una
 * orden espera la aprobación de un superior, y ese no se resuelve acá.
 */
final readonly class ResolverFaltanteAction
{
    public function __construct(
        private HistorialDePieza $historial,
        private Parametros $parametros,
    ) {}

    public function execute(Faltante $faltante, ResolucionFaltante $resolucion, ?Estanteria $estanteria, ?string $nota, int $actorId): Faltante
    {
        return DB::transaction(function () use ($faltante, $resolucion, $estanteria, $nota, $actorId): Faltante {
            $faltante = Faltante::query()->whereKey($faltante->id)->lockForUpdate()->sole();
            if ($faltante->estado === EstadoFaltante::Resuelto && $faltante->resolucion === $resolucion && $faltante->resuelto_por === $actorId) {
                return $faltante;
            }
            if ($faltante->estado === EstadoFaltante::Resuelto) {
                throw new ReglaDeNegocioException('faltante_ya_resuelto', 'Otra persona ya resolvió esta diferencia.');
            }
            if ($faltante->estado === EstadoFaltante::EsperandoAprobacion || $faltante->origen === OrigenFaltante::RechazoOrden) {
                throw new ReglaDeNegocioException('faltante_espera_aprobacion', 'Este ajuste nace del rechazo de una orden: se aplica con la aprobación de un superior.');
            }

            $pieza = Pieza::query()->whereKey($faltante->pieza_id)->lockForUpdate()->sole();
            $ajuste = match ($resolucion) {
                ResolucionFaltante::UbicacionCorregida => $this->corregir($pieza, $estanteria, $faltante, $actorId),
                ResolucionFaltante::Baja => $this->darDeBaja($pieza, $faltante, $actorId),
                ResolucionFaltante::Aparecio => $this->aparecio($pieza, $faltante, $actorId),
            };

            $faltante->forceFill([
                'estado' => EstadoFaltante::Resuelto,
                'resolucion' => $resolucion,
                'nota' => $nota,
                'ajuste_stock_id' => $ajuste?->id,
                'resuelto_at' => CarbonImmutable::now(),
                'resuelto_por' => $actorId,
            ])->save();
            event(new PiezaMovida($pieza->id, $pieza->caso_id));

            return $faltante;
        });
    }

    private function corregir(Pieza $pieza, ?Estanteria $estanteria, Faltante $faltante, int $actorId): AjusteStock
    {
        if ($estanteria === null || ! $estanteria->activo) {
            throw new ReglaDeNegocioException('falta_la_estanteria', 'Elegí la estantería donde está la pieza.');
        }
        if ($pieza->solo_venta_directa && ! $this->parametros->booleano(StockParametro::ObleaPerdidaPermiteEstanteria)) {
            throw new ReglaDeNegocioException('oblea_perdida_no_va_a_estanteria', 'La oblea de esta pieza se perdió: no va a estantería y queda solo para venta directa.');
        }

        $desde = $pieza->situacion;
        $estanteriaDesde = $pieza->estanteria_id;
        $pieza->forceFill(['situacion' => SituacionPieza::EnEstanteria, 'estanteria_id' => $estanteria->id, 'ubicacion_id' => $estanteria->ubicacion_id,
            'estructura_id' => null, 'recibida_at' => $pieza->recibida_at ?? CarbonImmutable::now(), 'recibida_por' => $pieza->recibida_por ?? $actorId,
            'updated_by' => $actorId])->save();
        $this->historial->anotar($pieza, MaquinaPieza::Situacion, $desde->value, SituacionPieza::EnEstanteria->value, $actorId,
            "Ubicación corregida: está en {$estanteria->nombre}", 'faltante', $faltante->uuid, $estanteriaDesde, $estanteria->id);

        return $this->ajuste($pieza, TipoAjusteStock::Ubicacion, "Ubicación corregida a {$estanteria->nombre}", $actorId);
    }

    private function darDeBaja(Pieza $pieza, Faltante $faltante, int $actorId): AjusteStock
    {
        $desde = $pieza->situacion;
        $pieza->forceFill(['situacion' => SituacionPieza::DadaDeBaja, 'estanteria_id' => null, 'estructura_id' => null, 'updated_by' => $actorId])->save();
        $this->historial->anotar($pieza, MaquinaPieza::Situacion, $desde->value, SituacionPieza::DadaDeBaja->value, $actorId,
            mb_substr("Baja del stock: {$faltante->motivo}", 0, 255), 'faltante', $faltante->uuid);

        return $this->ajuste($pieza, TipoAjusteStock::Baja, mb_substr($faltante->motivo, 0, 255), $actorId);
    }

    /** Si estaba viajando, apareció donde iba; si no, sigue donde el sistema decía. */
    private function aparecio(Pieza $pieza, Faltante $faltante, int $actorId): ?AjusteStock
    {
        $destino = $faltante->remito_interno_id === null ? null : RemitoInterno::query()->whereKey($faltante->remito_interno_id)->value('destino_ubicacion_id');
        if ($pieza->situacion !== SituacionPieza::EnTransito || ! is_int($destino)) {
            $this->historial->anotar($pieza, MaquinaPieza::Faltante, 'registrado', 'aparecio', $actorId, 'Apareció donde el sistema decía', 'faltante', $faltante->uuid);

            return null;
        }

        $pieza->forceFill(['situacion' => SituacionPieza::Desarmada, 'ubicacion_id' => $destino, 'recibida_at' => CarbonImmutable::now(),
            'recibida_por' => $actorId, 'updated_by' => $actorId])->save();
        $this->historial->anotar($pieza, MaquinaPieza::Situacion, SituacionPieza::EnTransito->value, SituacionPieza::Desarmada->value, $actorId,
            'Apareció en el destino del remito', 'faltante', $faltante->uuid);

        return $this->ajuste($pieza, TipoAjusteStock::Ubicacion, 'Apareció en el destino del remito', $actorId);
    }

    private function ajuste(Pieza $pieza, TipoAjusteStock $tipo, string $motivo, int $actorId): AjusteStock
    {
        return AjusteStock::query()->create([
            'pieza_id' => $pieza->id,
            'tipo' => $tipo,
            'motivo' => $motivo,
            'origen' => OrigenAjusteStock::Faltante,
            'aplicado_at' => CarbonImmutable::now(),
            'aplicado_por' => $actorId,
            'created_by' => $actorId,
        ]);
    }
}
