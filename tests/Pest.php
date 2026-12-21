<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Feature y tests de módulos (tests/Modules/<Modulo>/{Unit,Feature}): base MySQL real de tests.
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Modules');

pest()->extend(TestCase::class)->in('Unit');

require_once __DIR__.'/Helpers/identidad.php';
require_once __DIR__.'/Helpers/predio.php';
require_once __DIR__.'/Helpers/casos.php';
require_once __DIR__.'/Helpers/fotos.php';
