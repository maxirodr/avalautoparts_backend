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

    /** El 08, por regla, no se desarma ni se compacta (§6.1), salvo que haya vuelto al circuito de baja. */
    public function esFormulario08(int $casoId): bool;
}
