<?php

declare(strict_types=1);

namespace App\Shared\Modules;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Base de los providers de módulo (app/Modules/{Modulo}/Providers/{Modulo}ServiceProvider.php).
 * Carga, si existen:
 *  - Http/routes.php          → bajo /api/v1 con el grupo "api" (throttle + Sanctum stateful)
 *  - Database/Migrations/     → migraciones propias del módulo
 * Bindings de Contracts, listeners y tareas del scheduler los agrega cada módulo en register()/boot().
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public const string ROUTES_FILE = 'Http/routes.php';

    public const string MIGRATIONS_DIRECTORY = 'Database/Migrations';

    public function boot(): void
    {
        $this->loadModuleRoutes();
        $this->loadModuleMigrations();
    }

    /** Raíz del módulo: el provider vive en {Modulo}/Providers/. */
    protected function moduleDirectory(): string
    {
        return dirname((string) (new ReflectionClass($this))->getFileName(), 2);
    }

    private function loadModuleRoutes(): void
    {
        $routes = $this->moduleDirectory().DIRECTORY_SEPARATOR.self::ROUTES_FILE;

        if ($this->app->routesAreCached() || ! is_file($routes)) {
            return;
        }

        Route::prefix('api/v1')->middleware('api')->group($routes);
    }

    private function loadModuleMigrations(): void
    {
        $migrations = $this->moduleDirectory().DIRECTORY_SEPARATOR.self::MIGRATIONS_DIRECTORY;

        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }
    }
}
