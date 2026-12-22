<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(IdentidadPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum IdentidadPermiso: string implements PermisoDelModulo
{
    case AdministrarTodo = 'identidad.administrar_todo';

    case Usuarios = 'identidad.usuarios';

    case Roles = 'identidad.roles';

    case Delegar = 'identidad.delegar';

    case Franjas = 'identidad.franjas';

    case PermisosProtegidos = 'identidad.permisos_protegidos';

    case VerActividad = 'identidad.ver_actividad';

    case Parametros = 'parametros.editar';

    case Consultar = 'identidad.consultar';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::AdministrarTodo => PermisoDeclarado::escritura($this->value, Area::SISTEMA, 'Administrador general: todo lo de usuarios y permisos, incluidos los protegidos'),
            self::Usuarios => PermisoDeclarado::escritura($this->value, Area::SISTEMA, 'Dar de alta personas y ajustar sus accesos'),
            self::Roles => PermisoDeclarado::escritura($this->value, Area::SISTEMA, 'Crear roles y tildar qué ve y qué hace cada uno'),
            self::Delegar => PermisoDeclarado::escritura($this->value, Area::SISTEMA, 'Nombrar administradores por área'),
            self::Franjas => PermisoDeclarado::escritura($this->value, Area::SISTEMA, 'Definir el horario de acceso de cada perfil'),
            self::PermisosProtegidos => PermisoDeclarado::escritura($this->value, Area::SISTEMA, 'Transferir los permisos protegidos'),
            self::VerActividad => PermisoDeclarado::lectura($this->value, Area::SISTEMA, 'Consultar y exportar el registro de actividad'),
            self::Parametros => PermisoDeclarado::escritura($this->value, Area::SISTEMA, 'Cambiar los valores configurables y las palabras de los estados'),
            self::Consultar => PermisoDeclarado::lectura($this->value, Area::SISTEMA, 'Consultar usuarios, roles, permisos y configuración'),
        };
    }
}
