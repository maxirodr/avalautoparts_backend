<?php

declare(strict_types=1);

namespace App\Shared\Mail;

use RuntimeException;

/** Un correo que iba a salir de verdad desde un entorno de prueba. El mensaje no lleva la casilla: termina en los logs. */
final class CasillaRealFueraDeProduccion extends RuntimeException
{
    public static function create(): self
    {
        return new self('No salió: fuera de producción solo se le escribe a las casillas de prueba.');
    }
}
