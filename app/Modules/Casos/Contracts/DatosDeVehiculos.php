<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Los datos del vehículo en lote (arquitectura §2, Casos). Los usa Stock para la consulta del mostrador. */
interface DatosDeVehiculos
{
    /**
     * @param  list<int>  $casoIds
     * @return array<int, DatosVehiculo> por caso_id
     */
    public function de(array $casoIds): array;
}
