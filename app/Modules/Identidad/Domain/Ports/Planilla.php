<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Ports;

/** Escribe una planilla de Excel fila por fila, sin armarla entera en memoria (exportar el registro, C.11). */
interface Planilla
{
    /**
     * @param  list<string>  $encabezados
     * @param  iterable<list<string|int|bool|null>>  $filas
     */
    public function escribir(string $destino, array $encabezados, iterable $filas): void;
}
