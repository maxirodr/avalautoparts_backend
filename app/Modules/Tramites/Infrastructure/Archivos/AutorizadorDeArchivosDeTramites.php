<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Archivos;

use App\Models\User;
use App\Modules\Tramites\Contracts\TramitesPermiso;
use App\Shared\Archivos\Archivo;
use App\Shared\Archivos\AutorizadorDeArchivos;

/** Los comprobantes de compra y las denuncias los ve quien lleva el stock de obleas (§6.3). */
final class AutorizadorDeArchivosDeTramites implements AutorizadorDeArchivos
{
    public function puedeVer(User $persona, Archivo $archivo): bool
    {
        return $persona->can(TramitesPermiso::Obleas->value);
    }
}
