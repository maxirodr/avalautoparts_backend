<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * El día del cambio (E1-IMP-08 crit. 1): desde qué número sigue el RP. Ningún RP se renumera ni se reutiliza
 * (E1-IMP-03 crit. 3), así que el número nuevo tiene que ser mayor que todo RP ya cargado o ya entregado.
 */
interface NumeracionDelRp
{
    /** El mayor RP que tiene un caso hoy (migrado o nuevo); null si no hay ninguno. */
    public function mayorCargado(): ?int;

    /** El RP que va a recibir el próximo caso nuevo (no reserva nada). */
    public function siguiente(): int;

    /**
     * El próximo caso nuevo recibe `$numero`.
     *
     * @throws ReglaDeNegocioException `rp_ya_usado` si `$numero` es menor o igual al mayor RP cargado, o menor al
     *                                 que ya iba a salir (un número ya entregado no se vuelve a dar)
     */
    public function continuarDesde(int $numero): void;
}
