<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Infrastructure\Archivos;

use App\Models\User;
use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Casos08\Contracts\Casos08Permiso;
use App\Shared\Archivos\Archivo;
use App\Shared\Archivos\AutorizadorDeArchivos;

/** Los comprobantes del 08 los ve quien lleva los 08, quien decide si vuelven a la baja y quien ve los costos (§6.11). */
final class AutorizadorDeArchivosDelExpediente implements AutorizadorDeArchivos
{
    public function puedeVer(User $persona, Archivo $archivo): bool
    {
        return $persona->canAny([Casos08Permiso::Gestionar->value, Casos08Permiso::DecidirDesarme->value, CasosPermiso::VerCostos->value]);
    }
}
