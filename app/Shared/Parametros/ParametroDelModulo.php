<?php

declare(strict_types=1);

namespace App\Shared\Parametros;

use BackedEnum;

/**
 * Lo implementa el enum de parámetros de cada módulo (`Contracts/<Modulo>Parametro`).
 * El código pide `Parametros::dias(TramitesParametro::PlazoFinTramite)`; nunca la clave suelta ni el número.
 */
interface ParametroDelModulo extends BackedEnum
{
    public function definicion(): ParametroDeclarado;
}
