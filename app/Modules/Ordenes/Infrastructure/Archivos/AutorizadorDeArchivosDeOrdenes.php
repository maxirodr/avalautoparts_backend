<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Archivos;

use App\Models\User;
use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Shared\Archivos\Archivo;
use App\Shared\Archivos\AutorizadorDeArchivos;

/** Las fotos de las consultas y de los rechazos las ve quien trabaja con órdenes: el mostrador, el predio y supervisión. */
final class AutorizadorDeArchivosDeOrdenes implements AutorizadorDeArchivos
{
    public function puedeVer(User $persona, Archivo $archivo): bool
    {
        return $persona->canAny(array_map(fn (OrdenesPermiso $p): string => $p->value, [
            OrdenesPermiso::Consultar, OrdenesPermiso::ResponderConsulta, OrdenesPermiso::Trabajar,
            OrdenesPermiso::Rechazar, OrdenesPermiso::VerPropias, OrdenesPermiso::VerTodas,
        ]));
    }
}
