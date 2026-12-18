<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

/** Forma de una contraseña nueva (seguridad §1: largo mínimo 10). El front repite solo esta forma. */
final class ContrasenaNueva
{
    public const int LARGO_MINIMO = 10;

    /** @return array<string, string> */
    public static function mensajes(string $campo): array
    {
        return [
            "{$campo}.required" => 'Escribí la contraseña nueva.',
            "{$campo}.min" => 'La contraseña tiene que tener al menos '.self::LARGO_MINIMO.' caracteres.',
            "{$campo}.confirmed" => 'Las dos contraseñas no coinciden.',
        ];
    }
}
