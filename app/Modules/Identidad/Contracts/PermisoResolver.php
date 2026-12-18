<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

use BackedEnum;

/**
 * Permiso efectivo de una persona (ADR-004 §3):
 * efectivos = (⋃ permisos de sus roles activos ∪ ajustes "concede") − ajustes "quita".
 * Otros módulos lo usan en Policies (permiso + alcance); para rutas alcanza el middleware `permiso:`.
 */
interface PermisoResolver
{
    public function tiene(int $userId, BackedEnum|string $permiso): bool;

    /** @return list<string> claves `modulo.accion`, ordenadas */
    public function efectivos(int $userId): array;
}
