<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Http\Controllers;

use App\Modules\Importacion\Application\Actions\ApplyImportacionAction;
use App\Modules\Importacion\Application\Actions\SubirPlanillaAction;
use App\Modules\Importacion\Application\Data\PlanillaSubida;
use App\Modules\Importacion\Application\Queries\CorridasQuery;
use App\Modules\Importacion\Application\Queries\InformeImportacionQuery;
use App\Modules\Importacion\Domain\Enums\EstadoFila;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Models\Importacion;
use App\Modules\Importacion\Domain\Models\ImportacionFila;
use App\Modules\Importacion\Domain\Ports\EscritorInformeRechazos;
use App\Modules\Importacion\Http\Requests\SubirPlanillaRequest;
use App\Modules\Importacion\Http\Resources\CorridaResource;
use App\Modules\Importacion\Http\Resources\FilaResource;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * La herramienta de importación (§10, H-SIS-15, E1-IMP-06 crit. 1): se sube el Excel, se ve la vista previa con el
 * resultado de cada fila y se confirma. Ninguna fila con error se carga; el informe de errores se descarga.
 */
final readonly class CorridasController
{
    public function index(Request $request, CorridasQuery $corridas): JsonResponse
    {
        return ApiResponse::paginated($corridas->corridas(ApiResponse::perPage($request)), CorridaResource::class);
    }

    public function store(SubirPlanillaRequest $request, SubirPlanillaAction $subir): JsonResponse
    {
        $archivo = $request->file('archivo');
        assert($archivo instanceof UploadedFile);

        $importacion = $subir->execute(new PlanillaSubida(
            TipoImportacion::from($request->string('tipo')->toString()),
            (string) $archivo->getRealPath(),
            $archivo->getClientOriginalName(),
            $archivo->getMimeType() ?? 'application/octet-stream',
            $request->filled('ubicacion') ? $request->string('ubicacion')->toString() : null,
            $request->filled('desde') ? $request->string('desde')->toString() : null,
            $request->filled('hoja') ? $request->string('hoja')->toString() : null,
        ), Actor::desde($request));

        return ApiResponse::created($this->detalle($importacion), 'Planilla leída: revisá la vista previa y confirmá.');
    }

    public function show(string $corrida, CorridasQuery $corridas): JsonResponse
    {
        return ApiResponse::success($this->detalle($corridas->corrida($corrida)));
    }

    public function filas(Request $request, string $corrida, CorridasQuery $corridas): JsonResponse
    {
        $request->validate(['estado' => ['nullable', Rule::in(CorridasQuery::FILTROS)]]);
        $filtro = $request->filled('estado') ? $request->string('estado')->toString() : null;

        return ApiResponse::paginated(
            $corridas->filas($corridas->corrida($corrida), $filtro, ApiResponse::perPage($request)),
            FilaResource::class,
        );
    }

    public function aplicar(Request $request, string $corrida, CorridasQuery $corridas, ApplyImportacionAction $aplicar): JsonResponse
    {
        $importacion = $corridas->corrida($corrida);

        try {
            $aplicada = $aplicar->execute($importacion->uuid, Actor::desde($request)->userId());
        } catch (ImportacionException $e) {
            throw new ReglaDeNegocioException($e->codigo, $e->codigo === 'destino_no_disponible'
                ? 'Esta planilla todavía no se puede cargar.'
                : $e->getMessage());
        }

        return ApiResponse::success($this->detalle($aplicada), 'Importación confirmada.');
    }

    /** El informe de errores por fila, con sus celdas, para que el cliente corrija la planilla. */
    public function rechazos(string $corrida, CorridasQuery $corridas, EscritorInformeRechazos $escritor): BinaryFileResponse
    {
        $importacion = $corridas->corrida($corrida);
        $ruta = (string) tempnam(sys_get_temp_dir(), 'rechazos');
        $encabezados = array_keys(ImportacionFila::query()->where('importacion_id', $importacion->id)->orderBy('numero_fila')->first()->datos ?? []);
        $rechazos = ImportacionFila::query()
            ->where('importacion_id', $importacion->id)
            ->where('estado', EstadoFila::Error->value)
            ->orderBy('numero_fila')
            ->lazy()
            ->map(static fn (ImportacionFila $f): array => [
                'numero' => $f->numero_fila,
                'motivos' => array_map(Motivo::fromArray(...), $f->errores ?? []),
                'celdas' => $f->datos,
            ]);

        $escritor->escribir($ruta, $encabezados, $rechazos);

        return response()->download($ruta, "errores-{$importacion->uuid}.csv", ['Content-Type' => 'text/csv; charset=UTF-8'])->deleteFileAfterSend();
    }

    /** @return array<string, mixed> */
    private function detalle(Importacion $importacion): array
    {
        $informe = app(InformeImportacionQuery::class)->execute($importacion->uuid);

        return [
            ...(new CorridaResource($importacion))->resolve(),
            'rechazos_por_motivo' => $informe->rechazosPorMotivo,
            'avisos_por_motivo' => app(CorridasQuery::class)->avisosPorMotivo($importacion),
        ];
    }
}
