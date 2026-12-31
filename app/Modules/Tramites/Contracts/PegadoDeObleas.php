<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Lo que el depósito hace con la oblea de una pieza (§6.3, §6.4). La oblea sigue siendo de la pieza a la que el ente
 * se la asignó: acá no hay forma de pasarla a otra ni de darle otra a la pieza (D-304, D-143).
 */
interface PegadoDeObleas
{
    /**
     * Pega en la pieza la oblea leída (escaneada o tipeada). Solo la que el ente le asignó a esa pieza y cuando el
     * trámite lo habilita. Repetir el mismo pegado (mismo `uuid`, o una oblea ya pegada) no hace nada.
     *
     * @throws ReglaDeNegocioException `oblea_ilegible`, `pieza_sin_oblea`, `oblea_no_es_de_la_pieza`, `oblea_perdida`, `oblea_todavia_no_se_pega`
     */
    public function pegar(int $piezaId, string $codigo, string $uuid, int $actorId): ObleaDePieza;

    /**
     * La oblea de la pieza se perdió o se dañó después de asignada: sigue siendo de ella y la pieza queda solo para
     * venta directa (§6.3). Repetirlo no hace nada.
     *
     * @throws ReglaDeNegocioException `pieza_sin_oblea`
     */
    public function perdida(int $piezaId, string $motivo, int $actorId): void;
}
