<?php

declare(strict_types=1);

namespace App\Shared\Modules;

use App\Shared\Borradores\BorradorDelModulo;
use App\Shared\Borradores\CatalogoDeBorradores;
use App\Shared\Etiquetas\CatalogoEtiquetas;
use App\Shared\Etiquetas\EstadoConEtiqueta;
use App\Shared\Inicio\CatalogoDeInicio;
use App\Shared\Inicio\InicioDelModulo;
use App\Shared\Parametros\CatalogoParametros;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Permisos\CatalogoPermisos;
use App\Shared\Permisos\PermisoDelModulo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Base de los providers de módulo (app/Modules/{Modulo}/Providers/{Modulo}ServiceProvider.php).
 * Carga, si existen:
 *  - Http/routes.php                   → bajo /api/v1 con el grupo "api" (throttle + Sanctum stateful)
 *  - Database/Migrations/              → migraciones propias del módulo
 *  - Contracts/{Modulo}Permiso.php     → enum PermisoDelModulo: sus casilleros de la matriz (ADR-004)
 *  - Contracts/{Modulo}Parametro.php   → enum ParametroDelModulo: sus valores configurables (§12)
 *  - Contracts/{Modulo}Inicio.php      → enum InicioDelModulo: sus pantallas en el inicio de cada persona (C.0)
 *  - Contracts/{Modulo}Borrador.php    → enum BorradorDelModulo: sus cargas largas y el permiso de cada una
 *  - estados()                         → enums EstadoConEtiqueta: palabras editables de sus estados
 * Bindings de Contracts, listeners y tareas del scheduler los agrega cada módulo en register()/boot().
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public const string ROUTES_FILE = 'Http/routes.php';

    public const string MIGRATIONS_DIRECTORY = 'Database/Migrations';

    public function register(): void
    {
        $this->app->singletonIf(CatalogoPermisos::class);
        $this->app->singletonIf(CatalogoParametros::class);
        $this->app->singletonIf(CatalogoEtiquetas::class);
        $this->app->singletonIf(CatalogoDeInicio::class);
        $this->app->singletonIf(CatalogoDeBorradores::class);

        $this->registerDeclarations();
    }

    public function boot(): void
    {
        $this->loadModuleRoutes();
        $this->loadModuleMigrations();
    }

    /**
     * Enums de estado del módulo cuya palabra ve el cliente.
     *
     * @return list<class-string<EstadoConEtiqueta>>
     */
    protected function estados(): array
    {
        return [];
    }

    /** Raíz del módulo: el provider vive en {Modulo}/Providers/. */
    protected function moduleDirectory(): string
    {
        return dirname((string) (new ReflectionClass($this))->getFileName(), 2);
    }

    /** Namespace del módulo (App\Modules\{Modulo}). */
    protected function moduleNamespace(): string
    {
        $providersNamespace = (new ReflectionClass($this))->getNamespaceName();

        return substr($providersNamespace, 0, (int) strrpos($providersNamespace, '\\'));
    }

    private function registerDeclarations(): void
    {
        $module = basename($this->moduleDirectory());
        $contracts = $this->moduleNamespace().'\\Contracts\\'.$module;

        $permisos = $contracts.'Permiso';
        if (enum_exists($permisos) && is_subclass_of($permisos, PermisoDelModulo::class)) {
            $this->app->make(CatalogoPermisos::class)->registrarEnum($permisos);
        }

        $parametros = $contracts.'Parametro';
        if (enum_exists($parametros) && is_subclass_of($parametros, ParametroDelModulo::class)) {
            $this->app->make(CatalogoParametros::class)->registrarEnum($parametros);
        }

        $inicio = $contracts.'Inicio';
        if (enum_exists($inicio) && is_subclass_of($inicio, InicioDelModulo::class)) {
            $this->app->make(CatalogoDeInicio::class)->registrarEnum($inicio);
        }

        $borradores = $contracts.'Borrador';
        if (enum_exists($borradores) && is_subclass_of($borradores, BorradorDelModulo::class)) {
            $this->app->make(CatalogoDeBorradores::class)->registrarEnum($borradores);
        }

        foreach ($this->estados() as $estado) {
            $this->app->make(CatalogoEtiquetas::class)->registrar($estado);
        }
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
