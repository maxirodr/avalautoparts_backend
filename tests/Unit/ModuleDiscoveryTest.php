<?php

declare(strict_types=1);

use App\Shared\Modules\ModuleDiscovery;

dataset('modulos', fn (): array => require dirname(__DIR__).'/Architecture/modules.php');

it('descubre el ServiceProvider de los 14 módulos sin registro manual', function (): void {
    $modules = require dirname(__DIR__).'/Architecture/modules.php';
    $expected = array_map(fn (string $m): string => "App\\Modules\\{$m}\\Providers\\{$m}ServiceProvider", $modules);

    expect($modules)->toHaveCount(14)
        ->and(ModuleDiscovery::providers(app_path('Modules')))->toEqualCanonicalizing($expected);
});

it('registra el provider del módulo en la aplicación', function (string $module): void {
    expect(app()->getProvider("App\\Modules\\{$module}\\Providers\\{$module}ServiceProvider"))->not->toBeNull();
})->with('modulos');

it('el módulo tiene sus capas y su README', function (string $module): void {
    $folders = ['Contracts', 'Events', 'Http', 'Application', 'Domain', 'Infrastructure', 'Database/Migrations', 'Providers'];

    foreach ($folders as $folder) {
        expect(is_dir(app_path("Modules/{$module}/{$folder}")))->toBeTrue("Falta {$module}/{$folder}");
    }
    expect(is_file(app_path("Modules/{$module}/README.md")))->toBeTrue();
})->with('modulos');
