<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

/**
 * La sucursal que la persona eligió al entrar (C.0) o después, sin volver a entrar.
 * Es contexto de trabajo, no alcance: cambiarla no amplía permisos (seguridad §1).
 */
interface SucursalDeSesion
{
    /** id de `ubicaciones`, o null fuera de una sesión. */
    public function actual(): ?int;
}
