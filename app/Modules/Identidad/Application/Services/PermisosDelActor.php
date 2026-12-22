<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Services;

use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Shared\Auth\Actor;

/** Qué parte de la matriz puede tocar quien la edita (ADR-004 §5 y §6). */
final readonly class PermisosDelActor
{
    public function __construct(private PermisoResolver $resolver) {}

    /** Solo el administrador general (o quien tenga el casillero de protegidos) toca los permisos protegidos. */
    public function puedeTocarProtegidos(Actor $actor): bool
    {
        return $this->esAdministradorGeneral($actor)
            || $this->resolver->tiene($actor->userId(), IdentidadPermiso::PermisosProtegidos);
    }

    /** Quien solo consulta ve la grilla sin poder tildar nada. */
    public function editaLaMatriz(Actor $actor): bool
    {
        return $this->resolver->tiene($actor->userId(), IdentidadPermiso::Roles);
    }

    public function esAdministradorGeneral(Actor $actor): bool
    {
        return $this->resolver->tiene($actor->userId(), IdentidadPermiso::AdministrarTodo);
    }
}
