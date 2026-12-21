<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Archivos;

use App\Models\User;
use App\Modules\Stock\Contracts\StockPermiso;
use App\Shared\Archivos\Archivo;
use App\Shared\Archivos\AutorizadorDeArchivos;

/** Las fotos de una pieza las ve quien la consulta, quien trabaja en el depósito y quien la confirma. */
final class AutorizadorDeArchivosDeStock implements AutorizadorDeArchivos
{
    public function puedeVer(User $persona, Archivo $archivo): bool
    {
        return $persona->canAny([StockPermiso::Consultar->value, StockPermiso::Deposito->value, StockPermiso::ConfirmarPieza->value]);
    }
}
