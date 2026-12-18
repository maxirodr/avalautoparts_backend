<?php

declare(strict_types=1);

namespace App\Shared\Modules;

use Illuminate\Support\ServiceProvider;

/**
 * Descubre los providers de los módulos: app/Modules/{Modulo}/Providers/*ServiceProvider.php.
 * Agregar un módulo = crear la carpeta y su provider; no hay registro manual.
 */
final class ModuleDiscovery
{
    private const string MODULES_NAMESPACE = 'App\\Modules\\';

    private const string PROVIDERS_DIRECTORY = 'Providers';

    /**
     * @return list<class-string<ServiceProvider>>
     */
    public static function providers(string $modulesPath): array
    {
        $pattern = implode(DIRECTORY_SEPARATOR, [$modulesPath, '*', self::PROVIDERS_DIRECTORY, '*ServiceProvider.php']);
        $files = glob($pattern);
        $providers = [];

        foreach ($files === false ? [] : $files as $file) {
            $module = basename(dirname($file, 2));
            $class = self::MODULES_NAMESPACE.$module.'\\'.self::PROVIDERS_DIRECTORY.'\\'.basename($file, '.php');

            if (is_subclass_of($class, ServiceProvider::class)) {
                $providers[] = $class;
            }
        }

        sort($providers);

        return $providers;
    }
}
