<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Lo que impide trabajar un vehículo (arquitectura §5, reglas hermanas): el Caso Complicado bloquea el desarme
 * (§6.1) y un caso anulado sale de las listas de trabajo. Lo consultan Ordenes y Stock antes de desarmar o compactar.
 */
interface CasoBloqueos
{
    public function estaComplicado(int $casoId): bool;

    public function estaAnulado(int $casoId): bool;

    /**
     * El 08, por regla, no se desarma ni se compacta (§6.1): false mientras no se decida que vuelve al circuito
     * de baja (§6.11). El resto de los casos, true: el complicado y el anulado se preguntan aparte.
     */
    public function seDesarma(int $casoId): bool;

    /**
     * Lo mismo que `seDesarma`, en lote: de los casos pedidos, los que no se desarman.
     *
     * @param  list<int>  $casoIds
     * @return list<int>
     */
    public function queNoSeDesarman(array $casoIds): array;
}
