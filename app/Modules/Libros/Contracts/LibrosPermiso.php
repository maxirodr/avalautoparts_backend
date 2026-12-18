<?php

declare(strict_types=1);

namespace App\Modules\Libros\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(LibrosPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum LibrosPermiso: string implements PermisoDelModulo
{
    case Imprimir = 'libros.imprimir';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Imprimir => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Generar e imprimir los libros del ente'),
        };
    }
}
