<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Listeners;

use App\Modules\Casos\Events\CasoRegistrado;
use App\Modules\Casos\Events\DocumentoDelMotorCargado;
use App\Modules\Stock\Application\Actions\CargarMotorDel04camAction;

/** Sync, dentro de la transacción de quien publica: o quedan las dos cosas o ninguna. */
final readonly class CargarMotorDel04cam
{
    public function __construct(private CargarMotorDel04camAction $cargar) {}

    public function handle(CasoRegistrado|DocumentoDelMotorCargado $evento): void
    {
        $this->cargar->execute($evento->casoId, $evento->actorId);
    }
}
