<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\NumerosDeFabrica;
use App\Modules\Casos\Domain\Models\Vehiculo;

final class NumerosDeFabricaPorEloquent implements NumerosDeFabrica
{
    public function motor(int $casoId): ?string
    {
        return $this->numero($casoId, 'numero_motor');
    }

    public function chasis(int $casoId): ?string
    {
        return $this->numero($casoId, 'numero_chasis');
    }

    private function numero(int $casoId, string $columna): ?string
    {
        $numero = trim((string) Vehiculo::query()->where('caso_id', $casoId)->value($columna));

        return $numero === '' ? null : $numero;
    }
}
