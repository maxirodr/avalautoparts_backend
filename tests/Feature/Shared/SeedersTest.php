<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Identidad\Domain\Models\Rol;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\E2eBaseSeeder;
use Database\Seeders\E2eUsuariosSeeder;

it('el seeder de todo entorno es idempotente y no crea personas', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Rol::query()->count())->toBe(10)
        ->and(User::query()->count())->toBe(0);
});

it('el seeder de todo entorno no usa factories ni Faker (en el servidor no están)', function (): void {
    $fuentes = collect([
        database_path('seeders/DatabaseSeeder.php'),
        database_path('seeders/ConfiguracionDeNegocioSeeder.php'),
        app_path('Modules/Identidad/Database/Seeders/CatalogoPermisosSeeder.php'),
        app_path('Modules/Identidad/Database/Seeders/MatrizInicialSeeder.php'),
        app_path('Modules/Predio/Database/Seeders/UbicacionesInicialesSeeder.php'),
        app_path('Modules/Tramites/Database/Seeders/PiezasCatalogoSeeder.php'),
    ])->map(fn (string $f): string => (string) file_get_contents($f))->implode("\n");

    expect($fuentes)->not->toContain('factory(')->not->toContain('fake(')->not->toContain('Faker\\');
});

it('siembra un usuario @e2e.test por rol, con su rol de arranque', function (): void {
    config(['security.e2e_password' => 'clave-e2e-de-prueba']);
    $this->seed(E2eBaseSeeder::class);

    $vendedor = User::query()->where('email', 'vendedor@e2e.test')->firstOrFail();
    $multirol = User::query()->where('email', 'multirol@e2e.test')->firstOrFail();

    expect(User::query()->where('email', 'like', '%@e2e.test')->count())->toBe(12)
        ->and($vendedor->roles->pluck('nombre')->all())->toBe(['Vendedor'])
        ->and($multirol->roles->pluck('nombre')->sort()->values()->all())->toBe(['Buscador', 'Predio']);
});

it('los usuarios de prueba nunca se siembran en producción', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    app(E2eUsuariosSeeder::class)->run();
})->throws(RuntimeException::class, 'producción');
