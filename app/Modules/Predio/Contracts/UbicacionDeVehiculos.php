<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

/** Dónde está cada vehículo (arquitectura §2, `UbicacionVehiculo`). La usan Stock (mostrador) y Ordenes. */
interface UbicacionDeVehiculos
{
    public function actual(int $casoId): ?UbicacionActual;

    /**
     * En lote, para no consultar uno por uno (modelo de datos §15.3). Los que no tienen ubicación no vienen.
     *
     * @param  list<int>  $casoIds
     * @return array<int, UbicacionActual> por caso_id
     */
    public function actuales(array $casoIds): array;
}
