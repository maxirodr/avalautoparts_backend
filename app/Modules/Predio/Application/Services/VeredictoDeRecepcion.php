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
        return $this->deVarios([$caso])[$caso->id];
    }

    /**
     * El de cada uno, en lote: la pantalla de logística lo muestra para todos los vehículos de la página.
     *
     * @param  list<CasoResumen>  $casos
     * @return array<int, AptitudDelCaso> por caso_id
     */
    public function deVarios(array $casos): array
    {
        $noSeDesarman = array_flip($this->bloqueos->queNoSeDesarman(array_map(static fn (CasoResumen $c): int => $c->id, $casos)));
        $bloqueado = static fn (CasoResumen $c): ?AptitudDelCaso => match (true) {
            $c->rp === null => AptitudDelCaso::noApto('Está sin identificar: falta que administración complete sus datos.'),
            $c->complicado => AptitudDelCaso::noApto('Está marcado como Caso Complicado: no se desarma hasta que se levante la marca.'),
            isset($noSeDesarman[$c->id]) => AptitudDelCaso::noApto('Es un 08: se vende entero, no se desarma.'),
            default => null,
        };
        $porElTramite = $this->tramite->aptitudes(array_values(array_filter($casos, static fn (CasoResumen $c): bool => $bloqueado($c) === null)));

        $veredictos = [];
        foreach ($casos as $caso) {
            $veredictos[$caso->id] = $bloqueado($caso) ?? $porElTramite[$caso->id];
        }

        return $veredictos;
    }
}
