<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Services;

use App\Models\User;
use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Modules\Identidad\Domain\AlcanceDeAdministracion;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Shared\Auth\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/** Arma el alcance de quien administra personas y lo hace cumplir sobre personas, roles y permisos (ADR-004 §5). */
final readonly class AdministracionDePersonas
{
    public function __construct(private PermisoResolver $resolver) {}

    public function alcance(Actor $actor): AlcanceDeAdministracion
    {
        return $this->alcanceDe($actor->userId());
    }

    public function alcanceDe(int $userId): AlcanceDeAdministracion
    {
        $general = $this->resolver->tiene($userId, IdentidadPermiso::AdministrarTodo);

        return new AlcanceDeAdministracion(
            actorId: $userId,
            general: $general,
            todasLasPersonas: $this->resolver->tiene($userId, IdentidadPermiso::Usuarios),
            tocaProtegidos: $general || $this->resolver->tiene($userId, IdentidadPermiso::PermisosProtegidos),
            areaIds: $this->areasQueAdministra($userId),
            consulta: $this->resolver->tiene($userId, IdentidadPermiso::Consultar),
            editaTodaLaMatriz: $this->resolver->tiene($userId, IdentidadPermiso::Roles),
            rolesPropios: array_values(array_map(intval(...), DB::table('rol_user')->where('user_id', $userId)->pluck('rol_id')->all())),
        );
    }

    /** @return list<int> */
    public function areasQueAdministra(int $userId): array
    {
        if (! (bool) DB::table('users')->where('id', $userId)->value('activo')) {
            return [];
        }

        return array_values(DB::table('user_area_admin')->where('user_id', $userId)->orderBy('area_id')->pluck('area_id')
            ->map(fn (mixed $id): int => (int) $id)->all());
    }

    public function esAdministradorGeneral(int $userId): bool
    {
        return $this->resolver->tiene($userId, IdentidadPermiso::AdministrarTodo);
    }

    /** Administra personas por casillero o por área: un administrador de área no lo toca. */
    public function administraAlgo(int $userId): bool
    {
        return $this->resolver->tiene($userId, IdentidadPermiso::Usuarios)
            || DB::table('user_area_admin')->where('user_id', $userId)->exists();
    }

    public function puedeEditar(AlcanceDeAdministracion $alcance, User $persona): bool
    {
        return $alcance->editaPersona(
            $persona->id,
            $persona->area_id,
            $this->esAdministradorGeneral($persona->id),
            $this->administraAlgo($persona->id),
        );
    }

    /** Fuera de su alcance, 404 como si no existiera (seguridad.md §3); a la vista pero sin poder tocarla, 403. */
    public function exigirEditar(AlcanceDeAdministracion $alcance, User $persona): void
    {
        $this->exigirVer($alcance, $persona);

        if (! $this->puedeEditar($alcance, $persona)) {
            throw new AuthorizationException('Esta persona no está a tu cargo.');
        }
    }

    public function exigirVer(AlcanceDeAdministracion $alcance, User $persona): void
    {
        if (! $alcance->vePersona($persona->area_id)) {
            throw (new ModelNotFoundException)->setModel(User::class);
        }
    }

    public function exigirPermiso(AlcanceDeAdministracion $alcance, Permiso $permiso): void
    {
        if (! $alcance->otorgaPermiso($permiso->clave, $permiso->area_id, $permiso->protegido)) {
            throw new AuthorizationException("No podés dar ni quitar «{$permiso->descripcion}».");
        }
    }

    public function puedeAsignarRol(AlcanceDeAdministracion $alcance, Rol $rol): bool
    {
        return $alcance->asignaRol(array_values($rol->permisos
            ->reject(fn (Permiso $p): bool => $p->obsoleto)
            ->map(fn (Permiso $p): array => ['clave' => $p->clave, 'area_id' => $p->area_id, 'protegido' => $p->protegido])
            ->all()));
    }

    public function exigirRol(AlcanceDeAdministracion $alcance, Rol $rol): void
    {
        if (! $this->puedeAsignarRol($alcance, $rol)) {
            throw new AuthorizationException("No podés dar ni quitar el rol «{$rol->nombre}»: tiene permisos que no administrás.");
        }
    }
}
