<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Listeners;

use App\Modules\Predio\Events\VehiculoIdentificado;
use App\Modules\Stock\Application\Actions\CargarPiezasDelVehiculoAction;

/** Sync, dentro de la transacción de quien publica: o quedan las dos cosas o ninguna. */
final readonly class CargarPiezasAlIdentificar
{
    public function __construct(private CargarPiezasDelVehiculoAction $cargar) {}

    public function handle(VehiculoIdentificado $evento): void
    {
        $this->cargar->execute($evento->casoId, $evento->recepcionUuid, [], [], $evento->actorId);
    }
}
