<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Data\FilaResuelta;
use App\Modules\Tramites\Application\Services\RevisionDePlanilla;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Catalogo\DescripcionPieza;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogoAlias;
use App\Modules\Tramites\Domain\Models\PlanillaEnte;
use App\Modules\Tramites\Domain\Models\PlanillaEnteFila;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Administración dice qué pieza es cada renglón que quedó a revisar (ADR-009 §4 y §5): nunca se decide solo, porque
 * es una declaración jurada. Si lo pide, esa manera de escribirla queda recordada para las próximas planillas.
 */
final readonly class ResolveFilasPlanillaAction
{
    public function __construct(
        private TramiteBloqueado $tramites,
        private RevisionDePlanilla $revision,
    ) {}

    /** @param  list<FilaResuelta>  $resueltas */
    public function execute(string $planillaUuid, array $resueltas, Actor $actor): PlanillaEnte
    {
        return DB::transaction(function () use ($planillaUuid, $resueltas, $actor): PlanillaEnte {
            $tramite = $this->tramites->deLaPlanilla($planillaUuid);
            $planilla = PlanillaEnte::query()->where('uuid', $planillaUuid)->with('filas')->firstOrFail();
            $piezas = PiezaCatalogo::query()->whereIn('uuid', array_map(static fn (FilaResuelta $r): string => $r->piezaCatalogoUuid, $resueltas))->get()->keyBy('uuid');

            foreach ($resueltas as $resuelta) {
                $fila = $planilla->filas->firstWhere('numero_fila', $resuelta->fila)
                    ?? throw new ReglaDeNegocioException('planilla_fila_inexistente', 'Ese renglón no es de esta planilla.');
                $pieza = $piezas->get($resuelta->piezaCatalogoUuid)
                    ?? throw new ReglaDeNegocioException('pieza_inexistente', 'La pieza elegida no está en el catálogo.');

                if ($fila->yaPasoAlStock()) {
                    throw new ReglaDeNegocioException('planilla_fila_ya_cargada', "El renglón {$fila->numero_fila} ya está cargado en el stock, y su oblea no se cambia.");
                }

                $fila->forceFill([
                    'pieza_catalogo_id' => $pieza->id,
                    'codigo_pieza' => $pieza->codigo_oficial,
                    'resuelta_at' => CarbonImmutable::now(),
                    'resuelta_por' => $actor->userId(),
                ])->setRelation('piezaCatalogo', $pieza);

                if ($resuelta->recordar) {
                    $this->recordar($fila, $pieza);
                }
            }

            $this->revision->revisar($planilla, $tramite);
            $planilla->filas->each(static fn (PlanillaEnteFila $fila) => $fila->save());

            return $planilla;
        });
    }

    private function recordar(PlanillaEnteFila $fila, PiezaCatalogo $pieza): void
    {
        $descripcion = new DescripcionPieza($fila->descripcion);
        if ($descripcion->tieneCaracterIlegible() || $descripcion->normalizada() === '') {
            throw new ReglaDeNegocioException('alias_ilegible', 'Esa descripción no se lee completa: elegí la pieza sin recordarla.');
        }

        $alias = PiezaCatalogoAlias::query()->createOrFirst(['alias' => $descripcion->normalizada()], ['pieza_catalogo_id' => $pieza->id]);
        if ($alias->pieza_catalogo_id !== $pieza->id) {
            throw new ReglaDeNegocioException('alias_de_otra_pieza', 'Esa descripción ya está recordada para otra pieza del catálogo.');
        }
    }
}
