<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Resources;

use App\Modules\Identidad\Domain\AlcanceDeAdministracion;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use Illuminate\Database\Eloquent\Collection;

/**
 * La grilla tal como la pinta el panel. `editable` dice si quien mira puede tildar ese casillero
 * (los protegidos, solo el administrador general); el backend lo vuelve a verificar al guardar.
 */
final readonly class MatrizResource
{
    /**
     * @param  Collection<int, Rol>  $roles
     * @param  Collection<int, Permiso>  $permisos
     */
    public function __construct(
        private Collection $roles,
        private Collection $permisos,
        private bool $puedeTocarProtegidos,
        private bool $esAdministradorGeneral,
        private AlcanceDeAdministracion $alcance,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $puedeEditar = $this->alcance->abreLaMatriz();
        $visibles = $this->permisos->pluck('clave')->all();

        return [
            'puede_editar' => $puedeEditar,
            'por_area' => $this->alcance->matrizPorArea(),
            'puede_tocar_protegidos' => $this->puedeTocarProtegidos,
            'es_administrador_general' => $this->esAdministradorGeneral,
            'roles' => $this->roles->map(fn (Rol $rol): array => [
                'uuid' => $rol->uuid,
                'nombre' => $rol->nombre,
                'area' => $rol->area?->nombre,
                'fijo' => $rol->fijo,
                'solo_lectura' => $rol->solo_lectura,
                'externo' => $rol->externo,
                'activo' => $rol->activo,
                'editable' => $puedeEditar && $this->alcance->editaRol($rol->id, $rol->area_id, $rol->fijo),
                'personas' => (int) $rol->getAttribute('usuarios_count'),
                'franjas' => $rol->franja_acceso,
                'permisos' => $rol->permisos->pluck('clave')->intersect($visibles)->sort()->values()->all(),
            ])->values()->all(),
            'permisos' => $this->permisos->map(fn (Permiso $permiso): array => [
                'clave' => $permiso->clave,
                'modulo' => explode('.', $permiso->clave, 2)[0],
                'descripcion' => $permiso->descripcion,
                'tipo' => $permiso->tipo->value,
                'protegido' => $permiso->protegido,
                'area' => $permiso->area->nombre,
                'editable' => $puedeEditar && (! $permiso->protegido || $this->puedeTocarProtegidos),
            ])->values()->all(),
        ];
    }
}
