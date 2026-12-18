<?php

declare(strict_types=1);

namespace App\Shared\Permisos;

use LogicException;

/**
 * Catálogo en memoria de todos los permisos que declaran los módulos.
 * La fuente de verdad de qué casilleros existen; la base guarda qué rol tilda cada uno.
 */
final class CatalogoPermisos
{
    /** @var array<string, PermisoDeclarado> */
    private array $permisos = [];

    /**
     * @param  class-string<PermisoDelModulo>  $enum
     */
    public function registrarEnum(string $enum): void
    {
        foreach ($enum::cases() as $caso) {
            $this->registrar($caso->definicion());
        }
    }

    public function registrar(PermisoDeclarado $permiso): void
    {
        $existente = $this->permisos[$permiso->clave] ?? null;

        if ($existente !== null && $existente !== $permiso) {
            throw new LogicException("El permiso [{$permiso->clave}] está declarado dos veces con datos distintos.");
        }

        $this->permisos[$permiso->clave] = $permiso;
    }

    /** @return array<string, PermisoDeclarado> */
    public function todos(): array
    {
        ksort($this->permisos);

        return $this->permisos;
    }

    public function existe(string $clave): bool
    {
        return isset($this->permisos[$clave]);
    }

    public function get(string $clave): ?PermisoDeclarado
    {
        return $this->permisos[$clave] ?? null;
    }
}
