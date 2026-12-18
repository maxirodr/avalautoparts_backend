<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Queries;

use App\Models\User;
use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Modules\Identidad\Domain\AlcanceDeAdministracion;
use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Domain\Models\PermisoAjuste;
use App\Modules\Identidad\Domain\Models\Rol;
use Illuminate\Support\Facades\DB;

/** Una persona como la muestra la pantalla de Usuarios: renglón del listado y ficha con sus ajustes. */
final readonly class FichaDePersonaQuery
{
    public function __construct(
        private PersonasQuery $personas,
        private AdministracionDePersonas $administracion,
        private PermisoResolver $resolver,
    ) {}

    /** @return array<string, mixed> */
    public function renglon(User $user, AlcanceDeAdministracion $alcance): array
    {
        return [
            'uuid' => $user->uuid,
            'nombre' => $user->name,
            'usuario' => $user->usuario,
            'email' => $user->email,
            'area' => $user->area === null ? null : ['uuid' => $user->area->uuid, 'nombre' => $user->area->nombre],
            'roles' => $user->roles->sortBy('nombre')->map(fn (Rol $r): array => ['uuid' => $r->uuid, 'nombre' => $r->nombre])->values()->all(),
            'sucursales' => $this->personas->sucursalesDe($user->id),
            'ultimo_acceso_at' => $user->ultimo_acceso_at?->toIso8601String(),
            'activo' => $user->activo,
            'editable' => $this->administracion->puedeEditar($alcance, $user),
        ];
    }

    /** @return array<string, mixed> */
    public function ficha(User $user, AlcanceDeAdministracion $alcance): array
    {
        $user->loadMissing(['roles', 'area']);

        $ajustes = PermisoAjuste::query()->with('permiso.area')->where('user_id', $user->id)->get()
            ->map(fn (PermisoAjuste $a): array => [
                'clave' => $a->permiso->clave,
                'descripcion' => $a->permiso->descripcion,
                'efecto' => $a->efecto->value,
                'motivo' => $a->motivo,
                'otorgado_por' => User::query()->whereKey($a->otorgado_por)->value('name'),
                'fecha' => $a->getAttribute('created_at')?->toIso8601String(),
                'editable' => $alcance->otorgaPermiso($a->permiso->clave, $a->permiso->area_id, $a->permiso->protegido),
            ])->sortBy('descripcion')->values()->all();

        $administra = Area::query()->whereIn('id', DB::table('user_area_admin')->where('user_id', $user->id)->select('area_id'))
            ->orderBy('nombre')->get()->map(fn (Area $a): array => ['uuid' => $a->uuid, 'nombre' => $a->nombre])->all();

        return [
            ...$this->renglon($user, $alcance),
            'ajustes' => $ajustes,
            'permisos' => $this->resolver->efectivos($user->id),
            'administra_areas' => $administra,
        ];
    }
}
