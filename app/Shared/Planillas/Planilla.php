<?php

declare(strict_types=1);

namespace App\Shared\Planillas;

/** Escribe una planilla de Excel fila por fila, sin armarla entera en memoria. */
interface Planilla
{
    /**
     * @param  list<string>  $encabezados
     * @param  iterable<list<string|int|float|bool|null>>  $filas
     */
    public function escribir(string $destino, array $encabezados, iterable $filas): void;
}
