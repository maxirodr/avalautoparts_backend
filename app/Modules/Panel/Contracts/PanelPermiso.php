<?php

declare(strict_types=1);

namespace App\Modules\Panel\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(PanelPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum PanelPermiso: string implements PermisoDelModulo
{
    case Ver = 'panel.ver';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Ver => PermisoDeclarado::lectura($this->value, Area::DIRECCION, 'Ver el panel de control'),
        };
    }
}
