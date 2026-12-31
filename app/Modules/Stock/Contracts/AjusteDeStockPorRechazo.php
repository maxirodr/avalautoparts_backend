<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * El ajuste de stock que nace del rechazo de una orden de desarme (§6.4, §6.5, C.4 «Aprobar el ajuste»): la pieza que
 * estaba rota o no está en el vehículo deja de figurar como recuperable. Órdenes lo llama recién cuando un superior
 * aprobó el pedido (mecanismo común de autorizaciones), dentro de la transacción de esa aprobación.
 */
interface AjusteDeStockPorRechazo
{
    /**
     * Da de baja la pieza y deja en su historia el motivo, la orden y la autorización. Repetirlo con la misma orden no
     * hace nada. Una pieza que ya no está puesta en el vehículo no se toca y se rechaza.
     *
     * @param  int|null  $autorizacionId  null solo si el cliente configuró que este ajuste no pide autorización
     *
     * @throws ReglaDeNegocioException `pieza_no_esta_puesta`
     */
    public function aplicar(string $piezaUuid, string $ordenUuid, string $motivo, ?int $autorizacionId, ?int $actorId): void;
}
