<?php

declare(strict_types=1);

namespace App\Modules\Predio\Infrastructure;

use App\Modules\Predio\Application\Actions\RetirarVehiculoAction;
use App\Modules\Predio\Contracts\RetiroDeVehiculos;

final readonly class RetiroDeVehiculosEloquent implements RetiroDeVehiculos
{
    public function __construct(private RetirarVehiculoAction $retirar) {}

    public function retirar(int $casoId, ?int $estructuraId, ?int $actorId): ?string
    {
        $cerrada = $this->retirar->execute($casoId, $estructuraId, $actorId);

        return $cerrada === null ? null : UbicacionActualDesdeFila::de($cerrada->load(UbicacionActualDesdeFila::RELACIONES))->etiqueta;
    }
}
