<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Planilla;

use DateInterval;
use DateTimeInterface;

/** Pasa celdas de cualquier lector a texto y arma los encabezados únicos de la hoja. */
final class Celdas
{
    /** Un número entero guardado como número (CUIT, RP, oblea) no tiene que salir "2.0111111112E+10". */
    public static function texto(mixed $valor): string
    {
        return match (true) {
            $valor === null => '',
            is_string($valor) => $valor,
            is_bool($valor) => $valor ? '1' : '0',
            is_int($valor) => (string) $valor,
            is_float($valor) => floor($valor) === $valor && abs($valor) < 1e15 ? sprintf('%.0f', $valor) : (string) $valor,
            $valor instanceof DateTimeInterface => $valor->format('H:i:s') === '00:00:00' ? $valor->format('Y-m-d') : $valor->format('Y-m-d H:i:s'),
            $valor instanceof DateInterval => $valor->format('%H:%I:%S'),
            default => '',
        };
    }

    /**
     * Encabezados vacíos → "columna_N"; repetidos → "Nombre (2)".
     *
     * @param  list<string>  $crudos
     * @return list<string>
     */
    public static function encabezados(array $crudos): array
    {
        $vistos = [];
        $encabezados = [];

        foreach ($crudos as $i => $crudo) {
            $base = trim((string) preg_replace('/\s+/u', ' ', $crudo));
            $base = $base === '' ? 'columna_'.($i + 1) : $base;
            $vistos[$base] = ($vistos[$base] ?? 0) + 1;
            $encabezados[] = $vistos[$base] === 1 ? $base : "{$base} ({$vistos[$base]})";
        }

        return $encabezados;
    }

    /** @param  list<string>  $valores */
    public static function vacia(array $valores): bool
    {
        foreach ($valores as $valor) {
            if (trim($valor) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $encabezados
     * @param  list<string>  $valores
     * @return array<string, string>
     */
    public static function porEncabezado(array $encabezados, array $valores): array
    {
        $celdas = [];

        foreach ($encabezados as $i => $encabezado) {
            $celdas[$encabezado] = $valores[$i] ?? '';
        }

        return $celdas;
    }
}
