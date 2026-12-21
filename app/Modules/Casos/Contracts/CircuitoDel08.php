<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Lo que el circuito del 08 cambia en el caso (§6.11). Lo usa Casos08, dentro de su transacción. */
interface CircuitoDel08
{
    /** El camino corto terminó: el caso pasa al histórico. Idempotente. */
    public function cerrar(int $casoId, string $motivo, ?int $actorId): void;

    /** El antieconómico vuelve al circuito de baja: desde ahí se desarma y se compacta como cualquiera. Idempotente. */
    public function volverALaBaja(int $casoId, int $actorId): void;

    /**
     * Los casos pedidos, en el mismo orden y en una sola consulta.
     *
     * @param  list<int>  $casoIds
     * @return array<int, CasoResumen> por id
     */
    public function resumenes(array $casoIds): array;
}
