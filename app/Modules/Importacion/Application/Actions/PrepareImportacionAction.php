<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Actions;

use App\Modules\Importacion\Application\Data\FilaProcesada;
use App\Modules\Importacion\Application\Data\ImportarArchivoData;
use App\Modules\Importacion\Application\Services\CatalogoImportadores;
use App\Modules\Importacion\Application\Services\ProcesadorPlanilla;
use App\Modules\Importacion\Domain\Enums\EstadoFila;
use App\Modules\Importacion\Domain\Enums\EstadoImportacion;
use App\Modules\Importacion\Domain\Esquemas\MapeoColumnas;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Models\Importacion;
use App\Modules\Importacion\Domain\Models\ImportacionFila;
use App\Modules\Importacion\Domain\Planilla\LectorPlanilla;
use Illuminate\Support\Facades\DB;

/**
 * Subir → leer → validar: deja la corrida registrada con cada fila y su resultado (la vista previa
 * y el informe de errores), sin tocar todavía los módulos destino. Se confirma con ApplyImportacionAction.
 *
 * El mismo archivo (mismo sha256) para el mismo tipo es la misma corrida: si ya se aplicó, se devuelve
 * tal cual; si no, se vuelve a validar.
 */
final readonly class PrepareImportacionAction
{
    private const int FILAS_POR_LOTE = 500;

    public function __construct(
        private LectorPlanilla $lector,
        private CatalogoImportadores $catalogo,
        private ProcesadorPlanilla $procesador,
    ) {}

    public function execute(ImportarArchivoData $data, ?int $usuarioId = null): Importacion
    {
        $esquema = $this->catalogo->esquema($data->tipo);
        $planilla = $this->lector->abrir($data->ruta, $data->hoja);
        MapeoColumnas::resolver($esquema, $planilla->encabezados);

        $sha256 = hash_file('sha256', $data->ruta);

        if ($sha256 === false) {
            throw ImportacionException::archivoIlegible('no se pudo calcular su huella');
        }

        return DB::transaction(function () use ($data, $usuarioId, $sha256, $esquema, $planilla): Importacion {
            $importacion = Importacion::query()
                ->where('tipo', $data->tipo->value)
                ->where('archivo_sha256', $sha256)
                ->lockForUpdate()
                ->first();

            if ($importacion !== null && ! $importacion->estado->admiteRevalidar()) {
                return $importacion;
            }

            $importacion ??= new Importacion(['tipo' => $data->tipo, 'archivo_sha256' => $sha256, 'created_by' => $usuarioId]);
            $importacion->fill([
                'archivo_nombre' => $data->nombreArchivo,
                'hoja' => $planilla->hoja,
                'ubicacion_id' => $data->ubicacionId,
                'desde' => $data->desde,
                'estado' => EstadoImportacion::Leida,
                'updated_by' => $usuarioId,
            ])->save();

            $importacion->filas()->delete();
            [$total, $errores, $omitidas] = $this->guardarFilas($importacion, $this->procesador->procesar($planilla, $esquema, $data->desde));

            $importacion->fill([
                'estado' => $errores === 0 ? EstadoImportacion::Validada : EstadoImportacion::ConErrores,
                'filas_total' => $total,
                'filas_ok' => $total - $errores - $omitidas,
                'filas_error' => $errores,
                'filas_omitidas' => $omitidas,
                'filas_con_aviso' => 0,
            ])->save();

            return $importacion;
        });
    }

    /**
     * @param  iterable<FilaProcesada>  $filas
     * @return array{int, int, int} total, rechazadas y omitidas
     */
    private function guardarFilas(Importacion $importacion, iterable $filas): array
    {
        $total = 0;
        $errores = 0;
        $omitidas = 0;
        $lote = [];
        $ahora = now();

        foreach ($filas as $fila) {
            $total++;
            $omitidas += $fila->omitida ? 1 : 0;
            $errores += $fila->esValida() || $fila->omitida ? 0 : 1;
            $estado = match (true) {
                $fila->omitida => EstadoFila::Omitida,
                $fila->esValida() => EstadoFila::Valida,
                default => EstadoFila::Error,
            };
            $lote[] = [
                'importacion_id' => $importacion->id,
                'numero_fila' => $fila->numero,
                'datos' => json_encode($fila->crudos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'normalizados' => $fila->esValida() ? json_encode($fila->normalizados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
                'estado' => $estado->value,
                'errores' => $estado !== EstadoFila::Error ? null : json_encode(
                    array_map(static fn (Motivo $m): array => $m->toArray(), $fila->motivos),
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                ),
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];

            if (count($lote) === self::FILAS_POR_LOTE) {
                ImportacionFila::query()->insert($lote);
                $lote = [];
            }
        }

        if ($lote !== []) {
            ImportacionFila::query()->insert($lote);
        }

        return [$total, $errores, $omitidas];
    }
}
