<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

/**
 * Un esquema cuyas filas tienen fecha: la corrida admite traer solo desde una fecha (E1-IMP-03 crit. 2,
 * "cuánto histórico se trae se define con el cliente"). Las anteriores quedan omitidas, no rechazadas.
 */
interface EsquemaConFecha
{
    /** @param  array<string, scalar|list<string>|null>  $normalizados */
    public function fechaDeLaFila(array $normalizados): ?string;
}
