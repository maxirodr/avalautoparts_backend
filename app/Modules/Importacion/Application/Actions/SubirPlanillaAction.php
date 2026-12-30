<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Actions;

use App\Modules\Importacion\Application\Data\ImportarArchivoData;
use App\Modules\Importacion\Application\Data\PlanillaSubida;
use App\Modules\Importacion\Application\Services\CatalogoImportadores;
use App\Modules\Importacion\Application\Services\LugaresDeLaCorrida;
use App\Modules\Importacion\Domain\Esquemas\EsquemaConFecha;
use App\Modules\Importacion\Domain\Esquemas\EsquemaConUbicacion;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Models\Importacion;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\ArchivoNuevo;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Subir el Excel desde la herramienta (§10, H-SIS-15, E1-IMP-06 crit. 1): queda la vista previa con el resultado de
 * cada fila y nada se carga hasta confirmar. La planilla de posiciones es de un predio y la del stock de un depósito:
 * sin elegirlo no se sube.
 */
final readonly class SubirPlanillaAction
{
    public function __construct(
        private CatalogoImportadores $catalogo,
        private LugaresDeLaCorrida $lugares,
        private PrepareImportacionAction $preparar,
        private AlmacenArchivos $archivos,
    ) {}

    public function execute(PlanillaSubida $planilla, Actor $actor): Importacion
    {
        $esquema = $this->catalogo->esquema($planilla->tipo);
        $ubicacionId = null;

        if ($esquema instanceof EsquemaConUbicacion) {
            $lugar = $planilla->ubicacionUuid === null ? null : $this->lugares->elegido($esquema->ubicacion(), $planilla->ubicacionUuid);
            $ubicacionId = $lugar->id ?? throw new ReglaDeNegocioException(
                'ubicacion_requerida',
                $esquema->ubicacion()->value === 'predio' ? 'Elegí de qué predio es la planilla.' : 'Elegí en qué depósito están las piezas.',
            );
        }

        $desde = $esquema instanceof EsquemaConFecha ? $planilla->desde : null;

        try {
            $importacion = $this->preparar->execute(
                new ImportarArchivoData($planilla->tipo, $planilla->ruta, $planilla->nombreArchivo, $planilla->hoja, $ubicacionId, $desde),
                $actor->userId(),
            );
        } catch (ImportacionException $e) {
            throw new ReglaDeNegocioException($e->codigo, $e->getMessage());
        }

        if ($importacion->archivo_id === null) {
            $contenido = (string) file_get_contents($planilla->ruta);
            $archivo = $this->archivos->guardar(new ArchivoNuevo(
                $contenido, $planilla->mime, 'planilla', 'importacion', 'importacion', $importacion->uuid, $planilla->nombreArchivo, $actor->userId(),
            ));
            $importacion->update(['archivo_id' => $archivo->id]);
        }

        return $importacion;
    }
}
