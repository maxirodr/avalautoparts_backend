<?php

declare(strict_types=1);

namespace App\Shared\Permisos;

use BackedEnum;

/**
 * Lo implementa el enum de permisos de cada módulo (`Contracts/<Modulo>Permiso`).
 * El ModuleServiceProvider lo descubre solo y lo suma al catálogo; el seeder lo sincroniza con la base.
 * En el código se pregunta siempre por permisos, nunca por roles (ADR-004 §2).
 */
interface PermisoDelModulo extends BackedEnum
{
    public function definicion(): PermisoDeclarado;
}
