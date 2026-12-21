<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Los números grabados de fábrica que ya están en la ficha del vehículo (§6.3: "lo toma automáticamente de la ficha
 * cuando ya está cargado"). Los usa Tramites. Son datos sensibles: no van a logs ni al registro de actividad.
 */
interface NumerosDeFabrica
{
    public function motor(int $casoId): ?string;

    public function chasis(int $casoId): ?string;
}
