<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Lo que Órdenes le avisa al stock cuando una orden de desarme queda lista (§6.4, §6.5): la pieza salió del vehículo
 * en el lugar donde está el vehículo y espera que la reciba el depósito de autopartes. Órdenes depende de Stock, nunca
 * al revés (arquitectura §1). Se llama dentro de la transacción de quien marca la orden lista.
 */
interface DesarmeDePiezas
{
    /**
     * Repetirlo con la misma orden no hace nada. Una pieza que ya no está puesta (descartada, vendida, ya desarmada por
     * otra orden) no se toca y se rechaza.
     *
     * @throws ReglaDeNegocioException `pieza_no_esta_puesta`
     */
    public function desarmada(string $piezaUuid, string $ordenUuid, ?int $actorId): void;
}
