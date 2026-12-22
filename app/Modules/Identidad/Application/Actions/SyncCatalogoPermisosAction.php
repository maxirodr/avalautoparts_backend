<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Permisos\CatalogoPermisos;
use App\Shared\Permisos\TipoPermiso;
use Illuminate\Support\Facades\DB;

/**
 * Lleva a la base el catálogo que declaran los módulos (ADR-004 §2). Idempotente, corre en cada deploy:
 * agrega los nuevos, actualiza descripción, área, tipo y protección, y nunca borra: lo que dejó de
 * declararse queda obsoleto (no se puede tildar ni otorga nada, y la historia de quién lo tenía se conserva).
 * Un permiso de lectura nuevo se tilda en los roles de solo lectura, que "ven todo" (§5.1): también lo de los módulos
 * que vienen. Solo al crearlo: si después el cliente se lo saca a un rol, no se le vuelve a poner.
 */
final readonly class SyncCatalogoPermisosAction
{
    public function __construct(private CatalogoPermisos $catalogo) {}

    /** @return array{nuevos: int, obsoletos: int} */
    public function execute(): array
    {
        return DB::transaction(function (): array {
            $declarados = $this->catalogo->todos();
            $nuevos = 0;

            foreach ($declarados as $declarado) {
                $area = Area::query()->firstOrCreate(['nombre' => $declarado->area], ['activo' => true]);
                $permiso = Permiso::query()->firstOrNew(['clave' => $declarado->clave]);
                $esNuevo = ! $permiso->exists;
                $nuevos += $esNuevo ? 1 : 0;
                $permiso->fill([
                    'area_id' => $area->id,
                    'tipo' => $declarado->tipo,
                    'protegido' => $declarado->protegido,
                    'descripcion' => $declarado->descripcion,
                    'obsoleto' => false,
                ])->save();

                if ($esNuevo && $declarado->tipo === TipoPermiso::Lectura) {
                    $this->darASoloLectura($permiso);
                }
            }

            $obsoletos = Permiso::query()
                ->whereNotIn('clave', array_keys($declarados))
                ->where('obsoleto', false)
                ->update(['obsoleto' => true]);

            event(new PermisosCambiados('catalogo'));

            return ['nuevos' => $nuevos, 'obsoletos' => $obsoletos];
        });
    }

    private function darASoloLectura(Permiso $permiso): void
    {
        foreach (Rol::query()->where('solo_lectura', true)->get() as $rol) {
            $rol->permisos()->syncWithoutDetaching([$permiso->id => ['created_at' => now()]]);
        }
    }
}
