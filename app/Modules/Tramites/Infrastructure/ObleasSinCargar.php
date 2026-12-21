<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure;

use App\Modules\Tramites\Contracts\ObleasDePiezas;

/** TODO(Tramites — E1-TRA-05): reemplazar por la que lee `obleas` cuando exista la tabla. Hoy no hay ninguna asignada. */
final class ObleasSinCargar implements ObleasDePiezas
{
    public function numeros(array $piezaIds): array
    {
        return [];
    }
}
