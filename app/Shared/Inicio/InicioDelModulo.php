<?php

declare(strict_types=1);

namespace App\Shared\Inicio;

use UnitEnum;

/**
 * Enum de las pantallas que el módulo suma al inicio: `Contracts/{Modulo}Inicio.php`, se descubre solo.
 * Se agrega cuando la pantalla existe, así el inicio nunca muestra un acceso que no lleva a ningún lado.
 */
interface InicioDelModulo extends UnitEnum
{
    public function acceso(): AccesoDeInicio;
}
