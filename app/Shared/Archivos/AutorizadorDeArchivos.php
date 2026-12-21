<?php

declare(strict_types=1);

namespace App\Shared\Archivos;

use App\Models\User;

/**
 * Quién puede ver los archivos de un módulo (ADR-007 §1): lo decide el dueño, con su permiso de la matriz.
 * Se registra en el provider del módulo: `AutorizadoresDeArchivos::registrar('casos', AutorizadorDeArchivosDeCasos::class)`.
 */
interface AutorizadorDeArchivos
{
    public function puedeVer(User $persona, Archivo $archivo): bool;
}
