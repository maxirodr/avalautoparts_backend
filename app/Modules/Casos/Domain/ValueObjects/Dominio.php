<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\ValueObjects;

/** El dominio (patente) normalizado: mayúsculas, sin espacios, guiones ni puntos (modelo de datos §4.4). */
final class Dominio
{
    public static function normalizar(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $limpio = mb_strtoupper((string) preg_replace('/[\s.\-]/u', '', $valor));

        return $limpio === '' ? null : $limpio;
    }
}
