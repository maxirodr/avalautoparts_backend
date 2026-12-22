<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Avisos\Database\Seeders\PlantillasDelEnteSeeder;
use App\Modules\Casos\Database\Seeders\CasosMaestrosSeeder;
use App\Modules\Identidad\Database\Seeders\CatalogoPermisosSeeder;
use App\Modules\Identidad\Database\Seeders\MatrizInicialSeeder;
use App\Modules\Predio\Database\Seeders\UbicacionesInicialesSeeder;
use App\Modules\Tramites\Database\Seeders\PiezasCatalogoSeeder;
use Illuminate\Database\Seeder;

/**
 * Lo que corre en todo entorno, producción incluida (`php artisan db:seed --force` en cada deploy).
 * Idempotente y sin factories ni Faker (en el servidor no hay dependencias de desarrollo).
 * Los usuarios de prueba van aparte: `php artisan db:seed --class=Database\\Seeders\\E2eBaseSeeder`.
 */
final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UbicacionesInicialesSeeder::class,
            CatalogoPermisosSeeder::class,
            ConfiguracionDeNegocioSeeder::class,
            MatrizInicialSeeder::class,
            PiezasCatalogoSeeder::class,
            CasosMaestrosSeeder::class,
            PlantillasDelEnteSeeder::class,
        ]);
    }
}
