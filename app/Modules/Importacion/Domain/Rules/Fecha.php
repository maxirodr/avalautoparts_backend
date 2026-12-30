<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Rules;

use DateTimeImmutable;

/** Fechas de las planillas: como las deja el lector (AAAA-MM-DD) o como se escriben acá (DD/MM/AAAA, con o sin hora). */
final class Fecha
{
    private const array FORMATOS = ['!Y-m-d', '!d/m/Y', '!d-m-Y', '!d/m/y', '!d.m.Y'];

    /** Devuelve AAAA-MM-DD, o null si no es una fecha que exista. */
    public static function normalizar(string $valor): ?string
    {
        $soloFecha = trim((string) preg_replace('/[ T]\d{1,2}:\d{2}(:\d{2})?.*$/', '', trim($valor)));

        foreach (self::FORMATOS as $formato) {
            $fecha = DateTimeImmutable::createFromFormat($formato, $soloFecha);
            $errores = DateTimeImmutable::getLastErrors();

            if ($fecha !== false && ($errores === false || ($errores['warning_count'] === 0 && $errores['error_count'] === 0))) {
                return $fecha->format('Y-m-d');
            }
        }

        return null;
    }
}
