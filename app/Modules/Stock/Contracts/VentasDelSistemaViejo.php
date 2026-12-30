<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Entre la E1 y la E3 lo que se vende por el sistema viejo se descuenta del stock nuevo con la carga diaria del
 * listado de ventas (E1-IMP-07). Si la venta se deshace allá ("Recuperar Venta"), la pieza vuelve.
 */
interface VentasDelSistemaViejo
{
    /**
     * Las piezas del vehículo con ese RP y esa pieza del catálogo que todavía no están vendidas.
     *
     * @return list<PiezaDisponible>
     */
    public function candidatas(int $rp, int $piezaCatalogoId): array;

    public function pieza(int $piezaId): ?PiezaDisponible;

    /** @throws ReglaDeNegocioException `pieza_no_disponible` si ya está vendida, reservada o comprometida */
    public function descontar(int $piezaId, ?int $actorId): void;

    /** La venta se deshizo en el sistema viejo: la pieza vuelve a estar disponible. Idempotente. */
    public function devolver(int $piezaId, ?int $actorId): void;
}
