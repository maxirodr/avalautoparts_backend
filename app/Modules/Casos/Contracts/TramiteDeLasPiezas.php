<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Si el trámite de las piezas del caso sigue sin finalizar (§6.4: con la constancia de compactación cargada, el caso
 * queda a la vista mientras «quede algo abierto»). Lo implementa Tramites: Casos no depende de él.
 */
interface TramiteDeLasPiezas
{
    public function sinFinalizar(int $casoId): bool;
}
