<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(Casos08Permiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum Casos08Permiso: string implements PermisoDelModulo
{
    case Gestionar = 'casos08.gestionar';

    case DecidirDesarme = 'casos08.decidir_desarme';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Gestionar => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Llevar los casos 08: espera, transferencias, trámites y seguimiento'),
            self::DecidirDesarme => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Decidir que un 08 antieconómico vuelve a la baja'),
        };
    }
}
