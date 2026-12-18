<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(ImportacionPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum ImportacionPermiso: string implements PermisoDelModulo
{
    case Ejecutar = 'importacion.ejecutar';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Ejecutar => PermisoDeclarado::escritura($this->value, Area::SISTEMA, 'Importar planillas y la información existente'),
        };
    }
}
