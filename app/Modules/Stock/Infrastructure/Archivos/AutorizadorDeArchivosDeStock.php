<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Archivos;

use App\Models\User;
use App\Modules\Stock\Application\Actions\RegistrarFaltanteAction;
use App\Modules\Stock\Contracts\StockPermiso;
use App\Shared\Archivos\Archivo;
use App\Shared\Archivos\AutorizadorDeArchivos;

/**
 * Las fotos de una pieza las ve quien la consulta, quien trabaja en el depósito y quien la confirma. La foto de un
 * faltante, quien lo registra y quien lo controla.
 */
final class AutorizadorDeArchivosDeStock implements AutorizadorDeArchivos
{
    public function puedeVer(User $persona, Archivo $archivo): bool
    {
        if ($archivo->propietario_tipo === RegistrarFaltanteAction::PROPIETARIO) {
            return $persona->canAny([StockPermiso::RegistrarFaltante->value, StockPermiso::ResolverFaltante->value, StockPermiso::ConsultarTodo->value]);
        }

        return $persona->canAny([StockPermiso::Consultar->value, StockPermiso::Deposito->value, StockPermiso::ConfirmarPieza->value]);
    }
}
