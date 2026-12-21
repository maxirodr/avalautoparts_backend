<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain;

use Carbon\CarbonImmutable;

/**
 * Horario de acceso por perfil (§5.2, ADR-004 §7). Cada rol tiene `null` (cualquier horario) o una lista de
 * franjas `{dias: [1..7], desde: "HH:MM", hasta: "HH:MM"}` (1 = lunes, 7 = domingo; `desde` incluido, `hasta`
 * no). Con varios roles vale la unión (DN-15): si alguno lo deja entrar a esa hora, entra. Un feriado se
 * trata como domingo (DH-24). Una lista vacía no deja entrar nunca (solo la usa el usuario de prueba e2e).
 */
final class HorarioDeAcceso
{
    public const int DOMINGO = 7;

    private const array DIAS = [1 => 'lun', 2 => 'mar', 3 => 'mié', 4 => 'jue', 5 => 'vie', 6 => 'sáb', 7 => 'dom'];

    /**
     * @param  list<list<array{dias: list<int>, desde: string, hasta: string}>|null>  $franjasPorRol  una entrada por rol activo
     * @param  CarbonImmutable  $momento  en hora de Argentina
     */
    public static function permite(array $franjasPorRol, CarbonImmutable $momento, bool $esFeriado): bool
    {
        if ($franjasPorRol === []) {
            return true;
        }

        $dia = $esFeriado ? self::DOMINGO : $momento->dayOfWeekIso;
        $hora = $momento->format('H:i');

        foreach ($franjasPorRol as $franjas) {
            if ($franjas === null) {
                return true;
            }

            foreach ($franjas as $franja) {
                if (in_array($dia, $franja['dias'], true) && $hora >= $franja['desde'] && $hora < $franja['hasta']) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Para el panel y el registro de actividad: "lun a vie de 08:00 a 18:00".
     *
     * @param  list<array{dias: list<int>, desde: string, hasta: string}>|null  $franjas
     */
    public static function describir(?array $franjas): string
    {
        if ($franjas === null) {
            return 'Cualquier horario';
        }

        return $franjas === [] ? 'Ningún horario' : implode('; ', array_map(
            fn (array $f): string => self::dias($f['dias'])." de {$f['desde']} a {$f['hasta']}",
            $franjas,
        ));
    }

    /** @param  list<int>  $dias */
    private static function dias(array $dias): string
    {
        $nombres = array_map(fn (int $dia): string => self::DIAS[$dia], $dias);
        $seguidos = count($dias) > 2 && $dias === range($dias[0], $dias[count($dias) - 1]);

        return $seguidos ? "{$nombres[0]} a {$nombres[count($nombres) - 1]}" : implode(', ', $nombres);
    }
}
