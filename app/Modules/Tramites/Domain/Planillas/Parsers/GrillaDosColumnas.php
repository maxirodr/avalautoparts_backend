<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Parsers;

use App\Modules\Tramites\Domain\Planillas\Pdf\PaginaPdf;
use App\Modules\Tramites\Domain\Planillas\Pdf\PalabraPdf;
use App\Modules\Tramites\Domain\Planillas\RenglonPlanilla;
use App\Shared\Obleas\FormatosOblea;
use App\Shared\Obleas\NumeroOblea;

/**
 * Empareja número ↔ descripción por posición, no por orden de lectura (ADR-009 §1): cada número
 * de oblea es el ancla de su celda, y cada palabra de descripción va con el número más cercano
 * en vertical dentro de su columna. Así una descripción en dos o cuatro renglones, centrada sobre
 * su número, queda entera con él, y la tabla puede tener cualquier cantidad de columnas.
 */
final readonly class GrillaDosColumnas
{
    /** Distancia vertical máxima (en renglones) entre una palabra de la descripción y su número. */
    private const float DISTANCIA_MAXIMA_EN_RENGLONES = 2.2;

    /** Dos números separados por menos que esto (en renglones) en x son de la misma columna. */
    private const float SEPARACION_DE_COLUMNAS_EN_RENGLONES = 3.0;

    public function __construct(private bool $descripcionAntesDelNumero) {}

    /**
     * @param  float|null  $desdeY  lo que está arriba (encabezado de la tabla) no es tabla
     * @return array{renglones: list<RenglonPlanilla>, sinUbicar: list<string>}
     */
    public function leer(PaginaPdf $pagina, ?float $desdeY): array
    {
        $palabras = array_values(array_filter(
            $pagina->palabras,
            static fn (PalabraPdf $palabra): bool => $desdeY === null || $palabra->centroY() > $desdeY,
        ));

        $numeros = array_values(array_filter($palabras, self::esNumero(...)));

        if ($numeros === []) {
            return ['renglones' => [], 'sinUbicar' => []];
        }

        $renglon = $pagina->altoDeRenglon();
        $distanciaMaxima = $renglon * self::DISTANCIA_MAXIMA_EN_RENGLONES;
        $columnas = $this->columnas($numeros, $renglon * self::SEPARACION_DE_COLUMNAS_EN_RENGLONES);
        $arriba = min(array_map(static fn (PalabraPdf $n): float => $n->centroY(), $numeros)) - $distanciaMaxima;
        $abajo = max(array_map(static fn (PalabraPdf $n): float => $n->centroY(), $numeros)) + $distanciaMaxima;

        /** @var array<int, array<int, list<PalabraPdf>>> $celdas columna → índice del número → palabras */
        $celdas = [];
        $sinUbicar = [];

        foreach ($palabras as $palabra) {
            if (self::esNumero($palabra) || $palabra->centroY() < $arriba || $palabra->centroY() > $abajo) {
                continue;
            }

            $columna = $this->columnaDeLaDescripcion($palabra, $columnas, $pagina->ancho);
            $indice = $columna === null ? null : $this->numeroMasCercano($palabra, $columnas[$columna], $distanciaMaxima);

            if ($columna === null || $indice === null) {
                $sinUbicar[] = $palabra;

                continue;
            }

            $celdas[$columna][$indice][] = $palabra;
        }

        $renglones = [];
        foreach ($columnas as $c => $numerosDeLaColumna) {
            foreach ($numerosDeLaColumna as $i => $numero) {
                $lineas = $pagina->renglones($celdas[$c][$i] ?? []);
                $descripcion = implode(' ', array_map(PaginaPdf::unir(...), $lineas));
                $renglones[] = new RenglonPlanilla($descripcion, $numero->texto, $pagina->numero);
            }
        }

        $sinUbicar = array_map(PaginaPdf::unir(...), $pagina->renglones($sinUbicar));

        return ['renglones' => $renglones, 'sinUbicar' => $sinUbicar];
    }

    public static function esNumero(PalabraPdf $palabra): bool
    {
        return FormatosOblea::delNumero(NumeroOblea::normalizar($palabra->texto)) !== null;
    }

    /**
     * Columnas de números, de izquierda a derecha, cada una de arriba abajo.
     *
     * @param  list<PalabraPdf>  $numeros
     * @return list<list<PalabraPdf>>
     */
    private function columnas(array $numeros, float $separacion): array
    {
        usort($numeros, static fn (PalabraPdf $a, PalabraPdf $b): int => $a->xMin <=> $b->xMin);

        $columnas = [];
        $actual = [];
        foreach ($numeros as $numero) {
            if ($actual !== [] && $numero->xMin - end($actual)->xMin > $separacion) {
                $columnas[] = $actual;
                $actual = [];
            }
            $actual[] = $numero;
        }
        $columnas[] = $actual;

        return array_map(static function (array $columna): array {
            usort($columna, static fn (PalabraPdf $a, PalabraPdf $b): int => $a->centroY() <=> $b->centroY());

            return $columna;
        }, $columnas);
    }

    /**
     * La franja de descripciones de cada columna: a la izquierda de sus números (04D) o a la
     * derecha (IPV), hasta la columna de números vecina.
     *
     * @param  list<list<PalabraPdf>>  $columnas
     */
    private function columnaDeLaDescripcion(PalabraPdf $palabra, array $columnas, float $anchoDePagina): ?int
    {
        $x = $palabra->centroX();
        $ultima = count($columnas) - 1;

        foreach ($columnas as $c => $columna) {
            if ($this->descripcionAntesDelNumero) {
                $desde = $c === 0 ? 0.0 : self::bordeDerecho($columnas[$c - 1]);
                $hasta = self::bordeIzquierdo($columna);
            } else {
                $desde = self::bordeDerecho($columna);
                $hasta = $c === $ultima ? $anchoDePagina : self::bordeIzquierdo($columnas[$c + 1]);
            }

            if ($x >= $desde && $x < $hasta) {
                return $c;
            }
        }

        return null;
    }

    /** @param list<PalabraPdf> $columna */
    private static function bordeIzquierdo(array $columna): float
    {
        $borde = PHP_FLOAT_MAX;
        foreach ($columna as $numero) {
            $borde = min($borde, $numero->xMin);
        }

        return $borde;
    }

    /** @param list<PalabraPdf> $columna */
    private static function bordeDerecho(array $columna): float
    {
        $borde = 0.0;
        foreach ($columna as $numero) {
            $borde = max($borde, $numero->xMax);
        }

        return $borde;
    }

    /** @param list<PalabraPdf> $numeros */
    private function numeroMasCercano(PalabraPdf $palabra, array $numeros, float $distanciaMaxima): ?int
    {
        $elegido = null;
        $menor = $distanciaMaxima;

        foreach ($numeros as $i => $numero) {
            $distancia = abs($numero->centroY() - $palabra->centroY());
            if ($distancia <= $menor) {
                $elegido = $i;
                $menor = $distancia;
            }
        }

        return $elegido;
    }
}
