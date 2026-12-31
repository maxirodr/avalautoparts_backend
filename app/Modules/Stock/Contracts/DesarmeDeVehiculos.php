<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/**
 * «Con las piezas cargadas por vehículo, el sistema arma solo la lista de los vehículos más desarmados» (§6.5). Stock
 * pone la cuenta; quién la ve y qué se decide con ella es de quien la muestra (Órdenes, logística, el panel). Solo lectura.
 */
interface DesarmeDeVehiculos
{
    /**
     * Los vehículos a medio desarmar (les salió al menos una pieza y les queda al menos una puesta), del más desarmado
     * al menos: por parte desarmada y, a igualdad, primero al que menos le falta.
     *
     * @return array{total: int, vehiculos: list<DesarmeDelVehiculo>}
     */
    public function masDesarmados(int $pagina, int $porPagina): array;

    /**
     * La cuenta de esos vehículos, estén como estén.
     *
     * @param  list<int>  $casoIds
     * @return array<int, DesarmeDelVehiculo> por caso_id; los que no tienen piezas cargadas no vienen
     */
    public function de(array $casoIds): array;
}
