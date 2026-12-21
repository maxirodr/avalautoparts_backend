<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\PapelesDelTramite;
use App\Modules\Tramites\Application\Data\PlanillaSubida;
use App\Modules\Tramites\Application\Data\ReadPlanillaEnteData;
use App\Modules\Tramites\Application\Services\EncabezadoDeLaPlanilla;
use App\Modules\Tramites\Application\Services\RevisionDePlanilla;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Catalogo\ResultadoCorrespondencia;
use App\Modules\Tramites\Domain\Enums\PlanillaEstado;
use App\Modules\Tramites\Domain\Enums\ResultadoFila;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PlanillaEnte;
use App\Modules\Tramites\Domain\Models\PlanillaEnteFila;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Planillas\Lectura\AvisoLectura;
use App\Modules\Tramites\Domain\Planillas\Lectura\InformeLectura;
use App\Modules\Tramites\Domain\Planillas\Lectura\RenglonInforme;
use App\Modules\Tramites\Domain\Planillas\Pdf\PlanillaIlegible;
use App\Modules\Tramites\Domain\Planillas\TipoPlanillaEnte;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Se sube el PDF del ente (§6.3): se lee, se controla que sea de este vehículo y de este circuito, y queda guardado
 * entre los papeles del caso con sus renglones para revisar. Todavía no carga nada en el stock. El mismo archivo dos
 * veces devuelve la planilla que ya estaba.
 */
final readonly class UploadPlanillaEnteAction
{
    public const string PAPEL = 'planilla_ente';

    public function __construct(
        private TramiteBloqueado $tramites,
        private ReadPlanillaEnteAction $leer,
        private RevisionDePlanilla $revision,
        private PapelesDelTramite $papeles,
        private CasoLookup $casos,
    ) {}

    public function execute(string $tramiteUuid, PlanillaSubida $subida, Actor $actor): PlanillaEnte
    {
        try {
            $informe = $this->leer->execute(new ReadPlanillaEnteData($subida->rutaTemporal));
        } catch (PlanillaIlegible $e) {
            throw new ReglaDeNegocioException($e->codigo, $e->getMessage());
        }

        return DB::transaction(function () use ($tramiteUuid, $subida, $informe, $actor): PlanillaEnte {
            $tramite = $this->tramites->porUuid($tramiteUuid);
            $sha256 = hash('sha256', $subida->contenido);
            $existente = PlanillaEnte::query()->where(['tramite_id' => $tramite->id, 'archivo_sha256' => $sha256])->first();
            if ($existente !== null) {
                return $existente;
            }

            $avisos = $this->controlarQueSeaDeEsteTramite($tramite, $informe);
            $papel = $this->papeles->guardar($tramite->caso_id, self::PAPEL, $subida->contenido, $subida->mime, $subida->nombre, $actor);

            $planilla = PlanillaEnte::query()->create([
                'tramite_id' => $tramite->id,
                'tipo' => $informe->planilla->tipo === TipoPlanillaEnte::Baja04d ? PlanillaEnte::INDIVIDUALIZACION : PlanillaEnte::FINAL_IPV,
                'archivo_id' => $papel->archivoId,
                'archivo_sha256' => $sha256,
                'estado' => PlanillaEstado::Leida,
                'filas_leidas' => count($informe->renglones),
                'encabezado' => EncabezadoDeLaPlanilla::paraGuardar($informe->planilla->encabezado),
                'avisos' => $avisos,
                'reemplaza_id' => PlanillaEnte::query()->where('tramite_id', $tramite->id)->max('id'),
                'created_by' => $actor->userId(),
                'updated_by' => $actor->userId(),
            ]);
            $this->guardarFilas($planilla, $informe);
            $this->revision->revisar($planilla, $tramite);
            $planilla->filas->each(static fn (PlanillaEnteFila $fila) => $fila->save());

            return $planilla;
        });
    }

    /** @return list<string> los avisos que no frenan */
    private function controlarQueSeaDeEsteTramite(Tramite $tramite, InformeLectura $informe): array
    {
        if ($informe->renglones === []) {
            throw new ReglaDeNegocioException('planilla_sin_piezas', 'La planilla no trae ninguna pieza.');
        }

        if ($informe->planilla->tipo->value !== $tramite->circuito->value) {
            throw new ReglaDeNegocioException('planilla_de_otro_circuito', $informe->planilla->tipo === TipoPlanillaEnte::Baja04d
                ? 'Es una planilla de baja física (04D) y este trámite va por la baja digital (IPV).'
                : 'Es una planilla de baja digital (IPV) y este trámite va por la baja física (04D).');
        }

        $avisos = array_map(static fn (AvisoLectura $aviso): string => $aviso->value, $informe->avisos);
        $enLaPlanilla = self::dominio($informe->planilla->encabezado->dominio);
        $delCaso = self::dominio($this->casos->porId($tramite->caso_id)?->dominio);

        if ($enLaPlanilla === '' || $delCaso === '') {
            return [...$avisos, 'dominio_sin_controlar'];
        }

        if ($enLaPlanilla !== $delCaso) {
            throw new ReglaDeNegocioException('planilla_de_otro_vehiculo', "La planilla es del dominio {$enLaPlanilla} y este vehículo es {$delCaso}.");
        }

        return $avisos;
    }

    private function guardarFilas(PlanillaEnte $planilla, InformeLectura $informe): void
    {
        $encontradas = [];
        foreach ($informe->renglones as $renglon) {
            if ($renglon->correspondencia->resultado === ResultadoCorrespondencia::Encontrada && $renglon->correspondencia->pieza !== null) {
                $encontradas[$renglon->fila] = $renglon->correspondencia->pieza->id;
            }
        }
        $codigos = PiezaCatalogo::query()->whereKey(array_values($encontradas))->pluck('codigo_oficial', 'id')->all();

        PlanillaEnteFila::query()->insert(array_map(static fn (RenglonInforme $renglon): array => [
            'planilla_ente_id' => $planilla->id,
            'numero_fila' => $renglon->fila,
            'codigo_pieza' => $codigos[$encontradas[$renglon->fila] ?? 0] ?? null,
            'descripcion' => mb_substr($renglon->renglon->descripcionOriginal, 0, 160),
            'numero_etiqueta_original' => mb_substr($renglon->renglon->numeroOriginal, 0, 40),
            'numero_etiqueta' => $renglon->numero?->valor(),
            'pieza_catalogo_id' => $encontradas[$renglon->fila] ?? null,
            'resultado' => ResultadoFila::CodigoDesconocido->value,
            'created_at' => now(),
        ], $informe->renglones));
    }

    private static function dominio(?string $dominio): string
    {
        return (string) preg_replace('/[^A-Z0-9]/', '', mb_strtoupper((string) $dominio));
    }
}
