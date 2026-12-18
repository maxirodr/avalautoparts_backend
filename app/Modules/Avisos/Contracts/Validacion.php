<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

use InvalidArgumentException;

/** Límites de los datos que recibe Avisos (columnas de `avisos`). Un error acá es de programación, no del usuario. */
final class Validacion
{
    public const int TIPO_MAX = 48;

    public const int CLAVE_MAX = 120;

    public const int TITULO_MAX = 160;

    public static function tipo(string $tipo): void
    {
        if (preg_match('/^[a-z0-9]+(?:_[a-z0-9]+)*$/', $tipo) !== 1 || strlen($tipo) > self::TIPO_MAX) {
            throw new InvalidArgumentException("El tipo de aviso [{$tipo}] tiene que ser snake_case de hasta ".self::TIPO_MAX.' caracteres.');
        }
    }

    public static function clave(string $clave): void
    {
        if (trim($clave) === '' || strlen($clave) > self::CLAVE_MAX) {
            throw new InvalidArgumentException('La clave de idempotencia del aviso es obligatoria y de hasta '.self::CLAVE_MAX.' caracteres.');
        }
    }

    public static function titulo(string $titulo): void
    {
        if (trim($titulo) === '' || mb_strlen($titulo) > self::TITULO_MAX) {
            throw new InvalidArgumentException('El título del aviso es obligatorio y de hasta '.self::TITULO_MAX.' caracteres.');
        }
    }
}
