<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Queries;

use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Domain\AlcanceDeAdministracion;
use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Predio\Contracts\Ubicaciones;

/**
 * Lo que el formulario de alta y edición ofrece, con `asignable` según el alcance de quien lo usa
 * (lo que un administrador de área no administra se ve, pero no se puede tocar). El backend lo vuelve a verificar.
 */
final readonly class OpcionesDeAdministracionQuery
{
    public function __construct(
        private AdministracionDePersonas $administracion,
        private Ubicaciones $ubicaciones,
    ) {}

    /** @return array<string, mixed> */
    public function para(AlcanceDeAdministracion $alcance): array
    {
        return [
            'areas' => Area::query()->where('activo', true)->orderBy('nombre')->get()
                ->map(fn (Area $a): array => ['uuid' => $a->uuid, 'nombre' => $a->nombre, 'asignable' => $alcance->alcanzaArea($a->id)])->all(),
            'roles' => Rol::query()->with('permisos')->orderBy('nombre')->get()
                ->map(fn (Rol $r): array => [
                    'uuid' => $r->uuid, 'nombre' => $r->nombre, 'activo' => $r->activo,
                    'asignable' => $this->administracion->puedeAsignarRol($alcance, $r),
                ])->all(),
            'sucursales' => array_map(fn ($u): array => ['uuid' => $u->uuid, 'nombre' => $u->nombre], $this->ubicaciones->propiasActivas()),
            'permisos' => Permiso::query()->with('area')->where('obsoleto', false)->orderBy('clave')->get()
                ->map(fn (Permiso $p): array => [
                    'clave' => $p->clave, 'descripcion' => $p->descripcion, 'area' => $p->area->nombre, 'protegido' => $p->protegido,
                    'ajustable' => $alcance->otorgaPermiso($p->clave, $p->area_id, $p->protegido),
                ])->all(),
            'es_administrador_general' => $alcance->general,
        ];
    }
}
