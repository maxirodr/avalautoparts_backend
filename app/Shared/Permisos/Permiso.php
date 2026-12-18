<?php

declare(strict_types=1);

namespace App\Shared\Permisos;

use BackedEnum;

/**
 * Atajo para proteger rutas: `->middleware(Permiso::requiere(StockPermiso::Mover))`.
 * El middleware `permiso` lo registra Identidad y resuelve contra la matriz editable.
 */
final class Permiso
{
    public const string MIDDLEWARE = 'permiso';

    public static function requiere(BackedEnum|string ...$permisos): string
    {
        $claves = array_map(
            static fn (BackedEnum|string $permiso): string => $permiso instanceof BackedEnum ? (string) $permiso->value : $permiso,
            $permisos,
        );

        return self::MIDDLEWARE.':'.implode(',', $claves);
    }
}
