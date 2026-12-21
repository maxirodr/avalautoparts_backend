<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Listeners;

use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Stock\Application\Actions\CargarPiezasDelVehiculoAction;

/** Sync, dentro de la transacción de quien publica: o quedan las dos cosas o ninguna. */
final readonly class CargarPiezasAlRecibir
{
    public function __construct(private CargarPiezasDelVehiculoAction $cargar) {}

    public function handle(VehiculoRecibido $evento): void
    {
        $this->cargar->execute($evento->casoId, $evento->recepcionUuid, $evento->diferencias, $evento->piezasConfirmadas, $evento->actorId);
    }
}
