<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(AvisosPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum AvisosPermiso: string implements PermisoDelModulo
{
    case Configurar = 'avisos.configurar';

    case Consultar = 'avisos.consultar';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Configurar => PermisoDeclarado::escritura($this->value, Area::SISTEMA, 'Configurar los avisos por correo de cada persona'),
            self::Consultar => PermisoDeclarado::lectura($this->value, Area::SISTEMA, 'Consultar la configuración de los avisos'),
        };
    }
}
