<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Contracts;

/**
 * La lista de los vehículos más desarmados (§6.5, E2-ORD-12): «la información que hoy les falta cuando deciden qué
 * mandar a terminar de desarmar». La muestran Órdenes, la pantalla de logística («cuánto les queda por desarmar», §6.1)
 * y el panel de la Entrega 3 (§6.10). Solo lectura: no decide nada.
 */
interface VehiculosMasDesarmados
{
    /**
     * Los que están a medio desarmar, del más desarmado al menos.
     *
     * @return array{total: int, vehiculos: list<VehiculoMasDesarmado>}
     */
    public function lista(int $pagina, int $porPagina): array;

    /**
     * Cuánto le queda por desarmar a cada uno de esos vehículos, estén como estén.
     *
     * @param  list<int>  $casoIds
     * @return array<int, VehiculoMasDesarmado> por caso_id; los que no tienen piezas cargadas no vienen
     */
    public function de(array $casoIds): array;
}
