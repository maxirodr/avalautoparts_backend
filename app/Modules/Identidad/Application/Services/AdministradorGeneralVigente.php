<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Services;

use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Modules\Identidad\Domain\Enums\EfectoAjuste;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Siempre tiene que quedar al menos un administrador general activo (ADR-004 §5): el sistema no se
 * queda sin dueño. Se verifica dentro de la transacción que cambia la matriz, antes de confirmarla.
 */
final class AdministradorGeneralVigente
{
    public function verificar(): void
    {
        $clave = IdentidadPermiso::AdministrarTodo->value;

        $quitados = DB::table('user_permiso_ajuste')
            ->join('permisos', 'permisos.id', '=', 'user_permiso_ajuste.permiso_id')
            ->where('permisos.clave', $clave)
            ->where('efecto', EfectoAjuste::Quita->value)
            ->pluck('user_id');

        $porRol = DB::table('rol_user')
            ->join('roles', 'roles.id', '=', 'rol_user.rol_id')
            ->join('rol_permiso', 'rol_permiso.rol_id', '=', 'roles.id')
            ->join('permisos', 'permisos.id', '=', 'rol_permiso.permiso_id')
            ->where('permisos.clave', $clave)
            ->where('roles.activo', true)
            ->where('roles.externo', false)
            ->pluck('rol_user.user_id');

        $porAjuste = DB::table('user_permiso_ajuste')
            ->join('permisos', 'permisos.id', '=', 'user_permiso_ajuste.permiso_id')
            ->where('permisos.clave', $clave)
            ->where('efecto', EfectoAjuste::Concede->value)
            ->pluck('user_id');

        $candidatos = $porRol->merge($porAjuste)->unique()->diff($quitados);

        $activos = DB::table('users')->whereIn('id', $candidatos)->where('activo', true)->exists();

        if (! $activos) {
            throw new ReglaDeNegocioException(
                'sin_administrador_general',
                'Tiene que quedar al menos una persona activa como administrador general.',
            );
        }
    }
}
