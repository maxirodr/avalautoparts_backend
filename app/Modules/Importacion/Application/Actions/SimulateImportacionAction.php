<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Actions;

use App\Modules\Importacion\Application\Data\AcumuladorInforme;
use App\Modules\Importacion\Application\Data\ImportarArchivoData;
use App\Modules\Importacion\Application\Data\InformeImportacion;
use App\Modules\Importacion\Application\Services\CatalogoImportadores;
use App\Modules\Importacion\Application\Services\ProcesadorPlanilla;
use App\Modules\Importacion\Domain\Planilla\LectorPlanilla;
use App\Modules\Importacion\Domain\Ports\EscritorInformeRechazos;

/**
 * Modo ensayo (dry-run): lee y valida todo el archivo igual que la corrida real, pero no escribe
 * nada en la base. Sirve para probar las planillas reales antes del corte.
 */
final readonly class SimulateImportacionAction
{
    public function __construct(
        private LectorPlanilla $lector,
        private CatalogoImportadores $catalogo,
        private ProcesadorPlanilla $procesador,
        private EscritorInformeRechazos $escritor,
    ) {}

    /** @param  string|null  $rutaInformeRechazos  si viene, deja ahí el informe de filas rechazadas */
    public function execute(ImportarArchivoData $data, ?string $rutaInformeRechazos = null): InformeImportacion
    {
        $esquema = $this->catalogo->esquema($data->tipo);
        $planilla = $this->lector->abrir($data->ruta, $data->hoja);
        $acumulador = new AcumuladorInforme;
        $rechazos = [];

        foreach ($this->procesador->procesar($planilla, $esquema, $data->desde) as $fila) {
            if ($fila->omitida) {
                $acumulador->omitir();

                continue;
            }

            $acumulador->sumar($fila->numero, $fila->motivos);

            if ($rutaInformeRechazos !== null && ! $fila->esValida()) {
                $rechazos[] = ['numero' => $fila->numero, 'motivos' => $fila->motivos, 'celdas' => $fila->crudos];
            }
        }

        if ($rutaInformeRechazos !== null) {
            $this->escritor->escribir($rutaInformeRechazos, $planilla->encabezados, $rechazos);
        }

        return $acumulador->informe($data->tipo->value);
    }
}
