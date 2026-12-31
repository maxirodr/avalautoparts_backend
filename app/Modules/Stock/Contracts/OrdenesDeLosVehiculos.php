<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/**
 * Lo que la compactación necesita saber de las órdenes de desarme (§6.4 «muestra si ese vehículo tiene… órdenes de
 * desarme abiertas»; el detalle del candidato: «cuántas piezas se pidieron»). Lo implementa Órdenes: Stock no depende
 * de él (arquitectura §1). Todo en lote.
 */
interface OrdenesDeLosVehiculos
{
    /**
     * @param  list<int>  $casoIds
     * @return array<int, int> caso_id → cuántas piezas de ese vehículo se pidieron; los que no tuvieron pedidos no vienen
     */
    public function piezasPedidas(array $casoIds): array;

    /**
     * @param  list<int>  $casoIds
     * @return list<int> los ids de las piezas de esos vehículos que tienen una orden de desarme abierta
     */
    public function piezasConOrdenAbierta(array $casoIds): array;
}
