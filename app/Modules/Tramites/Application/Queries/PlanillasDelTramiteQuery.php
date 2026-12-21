<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Queries;

use App\Models\User;
use App\Modules\Casos\Contracts\CompletarFicha;
use App\Modules\Casos\Contracts\DiferenciaConLaFicha;
use App\Modules\Tramites\Application\Services\ConstanciaDelIngeniero;
use App\Modules\Tramites\Application\Services\EncabezadoDeLaPlanilla;
use App\Modules\Tramites\Application\Services\RevisionDePlanilla;
use App\Modules\Tramites\Domain\Catalogo\DescripcionPieza;
use App\Modules\Tramites\Domain\Catalogo\PiezaDelIndice;
use App\Modules\Tramites\Domain\Enums\ResultadoFila;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PlanillaEnte;
use App\Modules\Tramites\Domain\Models\PlanillaEnteFila;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramitePieza;
use App\Modules\Tramites\Domain\Planillas\Lectura\EstadoRenglon;

/** Las planillas del ente de un trámite, y la previsualización de una con sus renglones en tres grupos (C.2). */
final readonly class PlanillasDelTramiteQuery
{
    public function __construct(
        private RevisionDePlanilla $revision,
        private CompletarFicha $ficha,
        private IndiceCatalogoQuery $catalogo,
        private ConstanciaDelIngeniero $constancia,
    ) {}

    /** @return list<array<string, mixed>> la última primero */
    public function lista(Tramite $tramite): array
    {
        $planillas = PlanillaEnte::query()->where('tramite_id', $tramite->id)->with('archivo')->orderByDesc('id')->get();
        $personas = User::query()->whereKey($planillas->pluck('created_by')->filter()->unique()->all())->pluck('name', 'id')->all();

        return array_values($planillas->map(fn (PlanillaEnte $p): array => $this->resumen($p, $personas[$p->created_by] ?? null))->all());
    }

    /** @return array<string, mixed> */
    public function detalle(PlanillaEnte $planilla): array
    {
        $planilla->load(['tramite', 'archivo', 'filas.piezaCatalogo']);
        $tramite = $planilla->tramite;
        // Contra lo que hay ahora: una oblea que recién se cargó en el stock ya no figura como faltante.
        $this->revision->revisar($planilla, $tramite);
        $sugerencias = $this->sugerencias($planilla);
        $cuantas = static fn (EstadoRenglon $grupo): int => $planilla->filas->filter(static fn (PlanillaEnteFila $f): bool => $f->resultado->grupo() === $grupo)->count();

        return [
            ...$this->resumen($planilla, User::query()->whereKey($planilla->created_by)->value('name')),
            'tramite_uuid' => $tramite->uuid,
            'se_puede_cargar' => $tramite->estado->yaSeEnvio(),
            'falta_constancia_ingeniero' => $this->faltaLaConstancia($planilla, $tramite),
            'encabezado' => $planilla->encabezado,
            'diferencias_con_la_ficha' => array_map(static fn (DiferenciaConLaFicha $d): array => [
                'campo' => $d->campo,
                'en_la_ficha' => $d->enLaFicha,
                'en_la_planilla' => $d->enLaPlanilla,
            ], $this->ficha->diferencias($tramite->caso_id, EncabezadoDeLaPlanilla::paraLaFicha($planilla->encabezado))),
            'totales' => [
                'listos' => $cuantas(EstadoRenglon::Listo),
                'a_revisar' => $cuantas(EstadoRenglon::ARevisar),
                'con_error' => $cuantas(EstadoRenglon::ConError),
                'cargados' => $planilla->filas->filter(static fn (PlanillaEnteFila $f): bool => $f->yaPasoAlStock())->count(),
            ],
            'renglones' => array_values($planilla->filas->map(static fn (PlanillaEnteFila $f): array => [
                'fila' => $f->numero_fila,
                'descripcion' => $f->descripcion,
                'numero' => $f->numero_etiqueta ?? $f->numero_etiqueta_original,
                'pieza' => $f->piezaCatalogo === null ? null : self::pieza($f->piezaCatalogo),
                'grupo' => $f->resultado->grupo()->value,
                'resultado' => $f->resultado->value,
                'detalle' => $f->detalle,
                'cargado' => $f->yaPasoAlStock(),
                'sugerencias' => $sugerencias[$f->numero_fila] ?? [],
            ])->all()),
            'declaradas_que_no_vinieron' => array_values($tramite->piezas()->with('piezaCatalogo')->where('figura_en_planilla', false)
                ->whereNotIn('pieza_catalogo_id', $planilla->filas->pluck('pieza_catalogo_id')->filter()->all())->get()
                ->map(static fn (TramitePieza $p): array => self::pieza($p->piezaCatalogo))->all()),
        ];
    }

    /** Aviso, no freno (ADR-009 §4): vino una pieza con asterisco y todavía no están los dos papeles del ingeniero. */
    private function faltaLaConstancia(PlanillaEnte $planilla, Tramite $tramite): bool
    {
        if (! $planilla->filas->contains(static fn (PlanillaEnteFila $f): bool => $f->piezaCatalogo?->requiere_ingeniero === true)) {
            return false;
        }
        $papeles = $this->constancia->papeles($tramite);

        return ! isset($papeles[ConstanciaDelIngeniero::INFORME], $papeles[ConstanciaDelIngeniero::CONSTANCIA]);
    }

    /**
     * Para lo que no se encontró solo: las piezas a las que se puede referir. Las elige una persona.
     *
     * @return array<int, list<array{pieza_uuid: string, codigo: string|null, descripcion: string}>>
     */
    private function sugerencias(PlanillaEnte $planilla): array
    {
        $sinPieza = $planilla->filas->filter(static fn (PlanillaEnteFila $f): bool => $f->resultado === ResultadoFila::CodigoDesconocido);
        if ($sinPieza->isEmpty()) {
            return [];
        }

        $indice = $this->catalogo->get();
        $catalogo = PiezaCatalogo::query()->get()->keyBy('id');
        $porFila = [];
        foreach ($sinPieza as $fila) {
            $candidatas = $indice->buscar(new DescripcionPieza($fila->descripcion))->candidatas;
            $porFila[$fila->numero_fila] = array_map(static fn (PiezaDelIndice $p): array => self::pieza($catalogo->findOrFail($p->id)), $candidatas);
        }

        return $porFila;
    }

    /** @return array{pieza_uuid: string, codigo: string|null, descripcion: string} */
    private static function pieza(PiezaCatalogo $pieza): array
    {
        return ['pieza_uuid' => $pieza->uuid, 'codigo' => $pieza->codigo_oficial, 'descripcion' => $pieza->descripcion];
    }

    /** @return array<string, mixed> */
    private function resumen(PlanillaEnte $planilla, ?string $subidaPor): array
    {
        return [
            'uuid' => $planilla->uuid,
            'estado' => $planilla->estado->value,
            'tipo' => $planilla->tipo,
            'piezas' => $planilla->filas_leidas,
            'avisos' => $planilla->avisos,
            'archivo_uuid' => $planilla->archivo->uuid,
            'nombre' => $planilla->archivo->nombre_original,
            'subida_at' => $planilla->created_at->toIso8601String(),
            'subida_por' => $subidaPor,
            'cargada_at' => $planilla->aplicada_at?->toIso8601String(),
        ];
    }
}
