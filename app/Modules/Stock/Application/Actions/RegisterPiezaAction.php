<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Data\NuevaPieza;
use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Events\PiezaStockeada;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;

/**
 * Da de alta una pieza en el stock (§6.4). Una pieza sin documentación se identifica por el RP de su vehículo
 * (invariante 3): sin caso solo entra la migrada que se compró a otro desarmadero, con su código interno (DM-06).
 * La con documentación nace pendiente de habilitación; la sin documentación no aplica; el motor del 04CAM nace
 * habilitado, porque su documento es el formulario original y no una oblea del ente.
 */
final readonly class RegisterPiezaAction
{
    public function __construct(private HistorialDePieza $historial) {}

    public function execute(NuevaPieza $nueva, ?int $actorId): Pieza
    {
        if ($nueva->casoId === null && ($nueva->origen !== OrigenPieza::Migracion || $nueva->codigoInternoLegado === null)) {
            throw new ReglaDeNegocioException('pieza_sin_vehiculo', 'La pieza tiene que salir de un vehículo con su RP.');
        }

        if ($nueva->casoId !== null && $nueva->rp === null) {
            throw new ReglaDeNegocioException('pieza_sin_rp', 'El vehículo todavía no tiene RP: la pieza no se puede identificar.');
        }

        if ($nueva->documentoCasoId !== null && ! $nueva->conDocumentacion) {
            throw new ReglaDeNegocioException('documento_sin_documentacion', 'Una pieza con documento propio es una pieza con documentación.');
        }

        $ahora = CarbonImmutable::now();
        $confirmada = $nueva->confirmacion === ConfirmacionPieza::Confirmada;

        $pieza = Pieza::query()->create(array_filter([
            'uuid' => $nueva->uuid,
            'caso_id' => $nueva->casoId,
            'rp' => $nueva->casoId === null ? null : $nueva->rp,
            'pieza_catalogo_id' => $nueva->piezaCatalogoId,
            'con_documentacion' => $nueva->conDocumentacion,
            'documento_caso_id' => $nueva->documentoCasoId,
            'confirmacion' => $nueva->confirmacion,
            'habilitacion' => $this->habilitacion($nueva),
            'situacion' => $nueva->situacion,
            'estado_comercial' => EstadoComercialPieza::Disponible,
            'estanteria_id' => $nueva->estanteriaId,
            'ubicacion_id' => $nueva->ubicacionId,
            'estado_conservacion' => $nueva->estadoConservacion,
            'observacion' => $nueva->observacion,
            'numero_grabado' => $nueva->numeroGrabado,
            'origen' => $nueva->origen,
            'codigo_interno_legado' => $nueva->codigoInternoLegado,
            'codigo_interno_auto_legado' => $nueva->codigoInternoAutoLegado,
            'recepcion_uuid' => $nueva->recepcionUuid,
            'confirmada_at' => $confirmada ? $ahora : null,
            'confirmada_por' => $confirmada ? $actorId : null,
            'stockeada_at' => $ahora,
            'stockeada_por' => $actorId,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ], fn (mixed $valor): bool => $valor !== null));

        $this->historial->anotar($pieza, MaquinaPieza::Alta, null, $nueva->confirmacion->value, $actorId, $nueva->motivo, 'origen', $nueva->origen->value);

        event(new PiezaStockeada($pieza->id, $pieza->caso_id));

        return $pieza;
    }

    private function habilitacion(NuevaPieza $nueva): HabilitacionPieza
    {
        return match (true) {
            ! $nueva->conDocumentacion => HabilitacionPieza::NoAplica,
            $nueva->origen === OrigenPieza::Motor04cam => HabilitacionPieza::Habilitada,
            // La migrada sin caso se compró a otro desarmadero ya habilitada: no tiene un trámite propio que esperar.
            $nueva->origen === OrigenPieza::Migracion && $nueva->casoId === null => HabilitacionPieza::Habilitada,
            // Con su oblea, el ente ya la autorizó: como en la planilla, habilitada si el trámite terminó.
            $nueva->tramiteFinalizado !== null => $nueva->tramiteFinalizado ? HabilitacionPieza::Habilitada : HabilitacionPieza::Autorizada,
            default => HabilitacionPieza::Pendiente,
        };
    }
}
