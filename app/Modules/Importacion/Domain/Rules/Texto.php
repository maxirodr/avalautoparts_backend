<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Rules;

final class Texto
{
    /** Saca espacios de más (incluido el no separable que dejan las planillas exportadas). */
    public static function limpio(string $valor): string
    {
        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $valor));
    }

    /** Clave de comparación: sin tildes, sin mayúsculas, solo letras y números. "Razón Social" → "razonsocial". */
    public static function claveEncabezado(string $valor): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', self::sinTildes(mb_strtolower(self::limpio($valor))));
    }

    /** Clave para detectar duplicados de nombres: sin tildes, sin mayúsculas, sin puntuación, espacios simples. */
    public static function claveNombre(string $valor): string
    {
        $base = self::sinTildes(mb_strtolower(self::limpio($valor)));

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $base));
    }

    public static function sinTildes(string $valor): string
    {
        return strtr($valor, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
        ]);
    }
}
