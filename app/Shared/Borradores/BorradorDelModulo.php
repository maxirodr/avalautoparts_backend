<?php

declare(strict_types=1);

namespace App\Shared\Borradores;

use App\Shared\Permisos\PermisoDelModulo;
use BackedEnum;

/**
 * Enum de las cargas largas del módulo que se guardan solas: `Contracts/{Modulo}Borrador.php`, se descubre solo.
 * El valor es el `tipo` del borrador. Guardarlo exige el permiso de hacer esa carga.
 */
interface BorradorDelModulo extends BackedEnum
{
    public function permiso(): PermisoDelModulo;
}
