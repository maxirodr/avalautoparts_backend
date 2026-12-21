<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

use App\Shared\Inicio\AccesoDeInicio;
use App\Shared\Inicio\InicioDelModulo;

/** Las pantallas de Identidad en el inicio. El Administrador del sistema abre en usuarios (DH-19). */
enum IdentidadInicio: string implements InicioDelModulo
{
    case Usuarios = 'usuarios';

    case Permisos = 'permisos';

    case Actividad = 'actividad';

    public function acceso(): AccesoDeInicio
    {
        return match ($this) {
            self::Usuarios => new AccesoDeInicio($this->value, 'Usuarios', [IdentidadPermiso::Usuarios, IdentidadPermiso::AdministrarTodo], orden: 900, abre: 900),
            self::Permisos => new AccesoDeInicio($this->value, 'Permisos', [IdentidadPermiso::Roles], orden: 910),
            self::Actividad => new AccesoDeInicio($this->value, 'Registro de actividad', [IdentidadPermiso::VerActividad], orden: 920),
        };
    }
}
