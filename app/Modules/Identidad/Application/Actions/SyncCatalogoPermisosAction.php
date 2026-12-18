<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Permisos\CatalogoPermisos;
use Illuminate\Support\Facades\DB;

/**
 * Lleva a la base el catálogo que declaran los módulos (ADR-004 §2). Idempotente, corre en cada deploy:
 * agrega los nuevos, actualiza descripción, área, tipo y protección, y nunca borra: lo que dejó de
 * declararse queda obsoleto (no se puede tildar ni otorga nada, y la historia de quién lo tenía se conserva).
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
                $nuevos += $permiso->exists ? 0 : 1;
                $permiso->fill([
                    'area_id' => $area->id,
                    'tipo' => $declarado->tipo,
                    'protegido' => $declarado->protegido,
                    'descripcion' => $declarado->descripcion,
                    'obsoleto' => false,
                ])->save();
            }

            $obsoletos = Permiso::query()
                ->whereNotIn('clave', array_keys($declarados))
                ->where('obsoleto', false)
                ->update(['obsoleto' => true]);

            event(new PermisosCambiados('catalogo'));

            return ['nuevos' => $nuevos, 'obsoletos' => $obsoletos];
        });
    }
}
