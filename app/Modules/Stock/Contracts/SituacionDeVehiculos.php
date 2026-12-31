<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/** Las partes de cada vehículo y lo que se decidió compactar, en lote. La usa la pantalla de logística (§6.1). Solo lectura. */
interface SituacionDeVehiculos
{
    /**
     * @param  list<int>  $casoIds
     * @return array<int, SituacionDelVehiculo> por caso_id: vienen todos los pedidos
     */
    public function de(array $casoIds): array;
}
