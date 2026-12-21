<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Services;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Tramites\Contracts\AptitudDelCaso;
use App\Modules\Tramites\Contracts\TramiteDeCaso;

/**
 * Apto o no apto para desarmar (§6.2): lo dice el sistema, no el receptor. Primero lo que bloquea el caso
 * (sin identificar, Complicado, 08 que se vende entero, §6.1) y después el trámite. El no apto se recibe igual.
 */
final readonly class VeredictoDeRecepcion
{
    public function __construct(
        private CasoBloqueos $bloqueos,
        private TramiteDeCaso $tramite,
    ) {}

    public function de(CasoResumen $caso): AptitudDelCaso
    {
        return match (true) {
            $caso->rp === null => AptitudDelCaso::noApto('Está sin identificar: falta que administración complete sus datos.'),
            $this->bloqueos->estaComplicado($caso->id) => AptitudDelCaso::noApto('Está marcado como Caso Complicado: no se desarma hasta que se levante la marca.'),
            ! $this->bloqueos->seDesarma($caso->id) => AptitudDelCaso::noApto('Es un 08: se vende entero, no se desarma.'),
            default => $this->tramite->aptitud($caso->id),
        };
    }
}
