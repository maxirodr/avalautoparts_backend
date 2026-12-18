<?php

declare(strict_types=1);

namespace App\Shared\Parametros;

/**
 * Tipos de parámetro (modelo de datos §4.1): dinero en centavos, porcentaje en puntos básicos,
 * hora como "HH:MM" en hora de Argentina.
 */
enum TipoParametro: string
{
    case Dinero = 'dinero';
    case Dias = 'dias';
    case DiasHabiles = 'dias_habiles';
    case Entero = 'entero';
    case Porcentaje = 'porcentaje';
    case Booleano = 'booleano';
    case Lista = 'lista';
    case Hora = 'hora';

    private const int PUNTOS_BASICOS_MAXIMOS = 10000;

    public function admite(mixed $valor): bool
    {
        return match ($this) {
            self::Dinero, self::Dias, self::DiasHabiles => is_int($valor) && $valor >= 0,
            self::Entero => is_int($valor),
            self::Porcentaje => is_int($valor) && $valor >= 0 && $valor <= self::PUNTOS_BASICOS_MAXIMOS,
            self::Booleano => is_bool($valor),
            self::Lista => is_array($valor) && array_is_list($valor),
            self::Hora => is_string($valor) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $valor) === 1,
        };
    }
}
