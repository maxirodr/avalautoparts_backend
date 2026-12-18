<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** Base de tests (y sus copias de `--parallel`: *_testing_test_N). */
    private const string TESTING_DATABASE_PATTERN = '/_testing(_test_\d+)?$/';

    /**
     * Freno de seguridad: los tests vacían la base (RefreshDatabase). Si la configuración
     * apunta a una base que no es de tests, no se corre nada.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = (string) $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if (preg_match(self::TESTING_DATABASE_PATTERN, $database) !== 1) {
            throw new RuntimeException("Los tests solo corren contra una base *_testing; la configurada es [{$database}].");
        }

        return $app;
    }
}
