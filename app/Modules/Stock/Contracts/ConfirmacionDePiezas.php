<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * «Cada vez que se consulta una pieza, el buscador la confirma al ir a verla» (§10): Órdenes lo llama desde la
 * respuesta a una consulta, para esa pieza sola. Es la misma confirmación de las tandas (E1-STK-04).
 */
interface ConfirmacionDePiezas
{
    /**
     * La pieza sugerida pasa a confirmada, con quién y cuándo. Si ya estaba confirmada no hace nada.
     *
     * @return bool true si cambió; false si ya estaba confirmada
     *
     * @throws ReglaDeNegocioException `pieza_ya_revisada` si otra persona la descartó
     */
    public function confirmarAlVerla(string $piezaUuid, ?int $actorId): bool;
}
