<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\ValueObjects;

/** CUIT: 11 dígitos con dígito verificador (módulo 11). El validador del borde no se relaja (plan de pruebas §2.1). */
final class Cuit
{
    private const array PESOS = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];

    /** @return string|null los 11 dígitos, o null si no es un CUIT válido */
    public static function normalizar(string $valor): ?string
    {
        $digitos = (string) preg_replace('/[\s.\-]/', '', $valor);

        if (preg_match('/^\d{11}$/', $digitos) !== 1) {
            return null;
        }

        return self::digitoVerificador(substr($digitos, 0, 10)) === (int) $digitos[10] ? $digitos : null;
    }

    /** Dígito verificador de los primeros 10 dígitos; -1 si no hay dígito posible. */
    public static function digitoVerificador(string $diezDigitos): int
    {
        $suma = 0;

        foreach (self::PESOS as $i => $peso) {
            $suma += (int) $diezDigitos[$i] * $peso;
        }

        return match ($resto = 11 - ($suma % 11)) {
            11 => 0,
            10 => -1,
            default => $resto,
        };
    }
}
