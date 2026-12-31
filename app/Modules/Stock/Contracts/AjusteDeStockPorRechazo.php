<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * El ajuste de stock que nace del rechazo de una orden de desarme (§6.4, §6.5, C.4 «Aprobar el ajuste / Rechazarlo»):
 * la pieza que estaba rota o no está en el vehículo queda en el control de faltantes esperando a un superior; aprobado,
 * se da de baja; no aprobado, sigue figurando donde estaba. Órdenes lo llama dentro de su transacción (el rechazo) y
 * de la del mecanismo común de autorizaciones (la aprobación). Órdenes depende de Stock, nunca al revés (DN-82).
 */
interface AjusteDeStockPorRechazo
{
    /**
     * Deja la diferencia en el control de faltantes, «esperando aprobación». Repetirlo con la misma orden no hace nada,
     * y tampoco si la pieza ya no figura puesta en el vehículo (no hay diferencia que anotar). `$autorizacionUuid` es el
     * pedido de aprobación que la espera en el mecanismo común de autorizaciones: el control de faltantes lo muestra para
     * llevar hasta ahí a quien lo resuelve.
     */
    public function pedir(string $piezaUuid, string $ordenUuid, string $motivo, int $actorId, ?string $autorizacionUuid = null): void;

    /**
     * Aprobado: da de baja la pieza, deja el ajuste con su autorización y la orden en la historia de la pieza, y
     * cierra la diferencia. Repetirlo con la misma orden no hace nada.
     *
     * @throws ReglaDeNegocioException `pieza_no_esta_puesta` si mientras tanto la pieza dejó de estar en el vehículo
     */
    public function aplicar(string $piezaUuid, string $ordenUuid, int $autorizacionId, int $actorId): void;

    /** No aprobado: la pieza sigue figurando en el vehículo y la diferencia se cierra con la nota del superior. */
    public function descartar(string $piezaUuid, string $ordenUuid, ?string $nota, int $actorId): void;
}
