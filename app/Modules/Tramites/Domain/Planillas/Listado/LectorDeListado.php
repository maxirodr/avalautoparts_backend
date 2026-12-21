<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Listado;

/** Abre el archivo del listado (Excel o CSV) y devuelve sus celdas. */
interface LectorDeListado
{
    /**
     * @return list<list<string>> las fechas de Excel, como AAAA-MM-DD
     *
     * @throws ListadoIlegible
     */
    public function filas(string $ruta, string $extension): array;
}
