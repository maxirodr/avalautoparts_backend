<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

use Carbon\CarbonImmutable;

/** Cuándo salió el vehículo hacia el predio y cuándo llegó, según los movimientos del caso (§6.1). */
interface ViajeDelVehiculo
{
    public function salio(int $casoId): ?CarbonImmutable;

    public function llego(int $casoId): ?CarbonImmutable;
}
