<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Casos\Contracts\CompletarFicha;
use App\Modules\Tramites\Application\Services\EncabezadoDeLaPlanilla;
use App\Modules\Tramites\Application\Services\ListaDePiezas;
use App\Modules\Tramites\Application\Services\MovimientosDeObleas;
use App\Modules\Tramites\Application\Services\RevisionDePlanilla;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Contracts\PiezasDelEnte;
use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\OrigenOblea;
use App\Modules\Tramites\Domain\Enums\PlanillaEstado;
use App\Modules\Tramites\Domain\Enums\ResultadoFila;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PlanillaEnte;
use App\Modules\Tramites\Domain\Models\PlanillaEnteFila;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramitePieza;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Exceptions\RequiereConfirmacion;
use App\Shared\Obleas\NumeroOblea;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Confirmar la planilla (§6.3, ADR-009 §4), todo o nada: cada renglón listo queda como pieza del vehículo, con
 * documentación y con su oblea. Los que quedan sin resolver no se cargan, y si los hay se pide confirmación.
 * Confirmarla otra vez solo suma lo que faltaba: nunca duplica una pieza ni cambia una oblea de lugar.
 */
final readonly class ApplyPlanillaEnteAction
{
    public function __construct(
        private TramiteBloqueado $tramites,
        private RevisionDePlanilla $revision,
        private PiezasDelEnte $stock,
        private MovimientosDeObleas $obleas,
        private ListaDePiezas $lista,
        private CompletarFicha $ficha,
    ) {}

    public function execute(string $planillaUuid, bool $confirmaIncompleta, Actor $actor): PlanillaEnte
    {
        return DB::transaction(function () use ($planillaUuid, $confirmaIncompleta, $actor): PlanillaEnte {
            $tramite = $this->tramites->deLaPlanilla($planillaUuid);
            $planilla = PlanillaEnte::query()->where('uuid', $planillaUuid)->with('filas')->firstOrFail();

            if ($planilla->estado === PlanillaEstado::Aplicada) {
                return $planilla;
            }

            if (! $tramite->estado->yaSeEnvio()) {
                throw new ReglaDeNegocioException('tramite_sin_enviar', 'Primero registrá el envío al ente: la planilla es su respuesta.');
            }

            $this->revision->revisar($planilla, $tramite);
            $listas = $planilla->filas->filter(static fn (PlanillaEnteFila $f): bool => ! $f->yaPasoAlStock() && $f->resultado === ResultadoFila::Ok);
            $sinResolver = $planilla->filas->filter(static fn (PlanillaEnteFila $f): bool => $f->resultado !== ResultadoFila::Ok)->count();

            if ($listas->isEmpty()) {
                throw new ReglaDeNegocioException('planilla_sin_renglones_listos', 'No hay renglones listos para cargar: resolvé primero los que quedaron a revisar.');
            }

            if ($sinResolver > 0 && ! $confirmaIncompleta) {
                throw new RequiereConfirmacion('planilla_incompleta', $sinResolver === 1
                    ? 'Queda 1 renglón sin resolver, que no se va a cargar. ¿Cargamos el resto?'
                    : "Quedan {$sinResolver} renglones sin resolver, que no se van a cargar. ¿Cargamos el resto?");
            }

            foreach ($listas as $fila) {
                $this->cargar($fila, $tramite, $actor->userId());
            }
            $planilla->filas->each(static fn (PlanillaEnteFila $fila) => $fila->save());

            $this->destildarLasQueNoVinieron($planilla, $tramite);
            $this->ficha->completar($tramite->caso_id, EncabezadoDeLaPlanilla::paraLaFicha($planilla->encabezado), $actor->userId());

            $planilla->forceFill([
                'estado' => $sinResolver === 0 ? PlanillaEstado::Aplicada : PlanillaEstado::ConErrores,
                'aplicada_at' => CarbonImmutable::now(),
                'aplicada_por' => $actor->userId(),
                'updated_by' => $actor->userId(),
            ])->save();

            return $planilla;
        });
    }

    private function cargar(PlanillaEnteFila $fila, Tramite $tramite, int $actorId): void
    {
        $numero = NumeroOblea::parse($fila->numero_etiqueta_original);
        $oblea = $this->obleas->buscar($numero)
            ?? $this->obleas->alta($numero, TipoOblea::Historica, OrigenOblea::EmitidaPorBaja, ObleaEstado::Emitida, $actorId, $tramite->id);

        $piezaId = $this->stock->autorizar($tramite->caso_id, (int) $fila->pieza_catalogo_id, $oblea->pieza_id, $tramite->estado === TramiteEstado::Finalizado, $actorId);
        $this->obleas->asignar($oblea, $piezaId, $tramite->id, $tramite->caso_id, $actorId);

        $renglon = $this->renglonDeLaLista($fila, $tramite, $actorId);
        $renglon->forceFill([
            'numero_etiqueta' => $oblea->numero,
            'figura_en_planilla' => true,
            'destildada_at' => null,
            'pieza_id' => $piezaId,
            'updated_by' => $actorId,
        ])->save();

        $fila->forceFill(['tramite_pieza_id' => $renglon->id, 'pieza_id' => $piezaId]);
    }

    /** La que trajo el ente sin estar declarada se suma a la lista, sin marcarla como parte de lo que Aval presentó. */
    private function renglonDeLaLista(PlanillaEnteFila $fila, Tramite $tramite, int $actorId): TramitePieza
    {
        return $tramite->piezas()->where('pieza_catalogo_id', $fila->pieza_catalogo_id)->first()
            ?? $this->lista->agregar($tramite, PiezaCatalogo::query()->findOrFail($fila->pieza_catalogo_id), null, $actorId);
    }

    /**
     * La pieza declarada que no vino no se pidió y no va a llevar oblea (§6.3). Si algún renglón todavía no se sabe
     * qué pieza es, no se destilda ninguna: podría ser esa.
     */
    private function destildarLasQueNoVinieron(PlanillaEnte $planilla, Tramite $tramite): void
    {
        if ($planilla->filas->contains(static fn (PlanillaEnteFila $f): bool => $f->pieza_catalogo_id === null)) {
            return;
        }

        $tramite->piezas()->where('figura_en_planilla', false)->whereNull('destildada_at')
            ->whereNotIn('pieza_catalogo_id', $planilla->filas->pluck('pieza_catalogo_id')->all())
            ->update(['destildada_at' => CarbonImmutable::now()]);
    }
}
