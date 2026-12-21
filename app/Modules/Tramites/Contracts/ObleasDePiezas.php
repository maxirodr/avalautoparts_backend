<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

/** La oblea que el ente le asignó a cada pieza (arquitectura §2, Tramites): una oblea, una pieza, para siempre. */
interface ObleasDePiezas
{
    /**
     * @param  list<int>  $piezaIds
     * @return array<int, string> pieza_id → número tal como lo imprime el ente; las que no tienen no vienen
     */
    public function numeros(array $piezaIds): array;

    public function deLaPieza(int $piezaId): ?ObleaDePieza;
}
