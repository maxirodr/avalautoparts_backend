<?php

declare(strict_types=1);

namespace App\Shared\Permisos;

/** El rol de solo lectura admite solo permisos de lectura (ADR-004 §3). */
enum TipoPermiso: string
{
    case Lectura = 'lectura';
    case Escritura = 'escritura';
}
