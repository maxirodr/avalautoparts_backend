<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Database\Seeders;

use App\Modules\Identidad\Application\Actions\SyncCatalogoPermisosAction;
use App\Modules\Identidad\Domain\Models\Area;
use App\Shared\Permisos\Area as AreaInicial;
use Illuminate\Database\Seeder;

/** Áreas de arranque + el catálogo de permisos que declaran los módulos. Idempotente: corre en cada deploy. */
final class CatalogoPermisosSeeder extends Seeder
{
    public function run(SyncCatalogoPermisosAction $sync): void
    {
        foreach (AreaInicial::iniciales() as $nombre) {
            Area::query()->firstOrCreate(['nombre' => $nombre], ['activo' => true]);
        }

        $sync->execute();
    }
}
