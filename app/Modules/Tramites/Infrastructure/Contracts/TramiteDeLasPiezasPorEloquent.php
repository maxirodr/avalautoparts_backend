<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\TramiteDeLasPiezas;
use App\Modules\Tramites\Contracts\TramiteDeCaso;

/** El mismo veredicto que usa el desarme: finalizado, o un caso que no lleva trámite de piezas propio (04C, 04CAM). */
final readonly class TramiteDeLasPiezasPorEloquent implements TramiteDeLasPiezas
{
    public function __construct(private TramiteDeCaso $tramites) {}

    public function sinFinalizar(int $casoId): bool
    {
        return ! $this->tramites->aptitud($casoId)->apto;
    }
}
