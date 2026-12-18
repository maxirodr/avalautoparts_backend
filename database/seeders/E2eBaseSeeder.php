<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Base común de las bases e2e y de desarrollo (plan de pruebas §5.2). Nunca en producción.
 * Cada línea suma acá los datos ficticios de su módulo.
 * Uso: `php artisan db:seed --class=Database\\Seeders\\E2eBaseSeeder`.
 */
final class E2eBaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Los datos de prueba no se siembran en producción.');
        }

        $this->call([
            DatabaseSeeder::class,
            E2eUsuariosSeeder::class,
        ]);
    }
}
