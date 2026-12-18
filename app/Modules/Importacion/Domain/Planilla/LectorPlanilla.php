<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Planilla;

use App\Modules\Importacion\Domain\Exceptions\ImportacionException;

/** Puerto: abre un archivo de planilla (xlsx, csv o la tabla HTML del sistema actual). */
interface LectorPlanilla
{
    /**
     * @param  string|null  $hoja  nombre de la hoja; null = la primera
     *
     * @throws ImportacionException formato no soportado, archivo ilegible u hoja inexistente
     */
    public function abrir(string $ruta, ?string $hoja = null): PlanillaLeida;
}
