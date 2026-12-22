<?php

declare(strict_types=1);

namespace App\Shared\Borradores;

use App\Shared\Permisos\PermisoDelModulo;
use LogicException;

/** Los tipos de borrador que declaran los módulos y el permiso de cada carga. */
final class CatalogoDeBorradores
{
    /** @var array<string, PermisoDelModulo> */
    private array $permisos = [];

    /** @param  class-string<BorradorDelModulo>  $enum */
    public function registrarEnum(string $enum): void
    {
        foreach ($enum::cases() as $borrador) {
            $tipo = (string) $borrador->value;
            if (isset($this->permisos[$tipo])) {
                throw new LogicException("El borrador [{$tipo}] está declarado dos veces.");
            }
            $this->permisos[$tipo] = $borrador->permiso();
        }
    }

    public function permisoDe(string $tipo): ?PermisoDelModulo
    {
        return $this->permisos[$tipo] ?? null;
    }
}
