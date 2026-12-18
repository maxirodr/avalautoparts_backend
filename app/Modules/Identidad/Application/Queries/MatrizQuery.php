<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Queries;

use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use Illuminate\Database\Eloquent\Collection;

/** La grilla del panel de permisos (C.11): roles en columnas, casilleros vigentes en filas. */
final class MatrizQuery
{
    /** @return Collection<int, Rol> */
    public function roles(): Collection
    {
        return Rol::query()
            ->with(['permisos:id,clave', 'area:id,nombre'])
            ->withCount('usuarios')
            ->orderByDesc('fijo')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, Permiso> */
    public function permisos(): Collection
    {
        return Permiso::query()
            ->with('area:id,nombre')
            ->where('obsoleto', false)
            ->orderBy('clave')
            ->get();
    }
}
