<?php

declare(strict_types=1);

/*
| Capas dentro de cada módulo, dependencias solo hacia adentro (ADR-003 §1):
| Http → Application → Domain; Infrastructure implementa puertos de Domain/Contracts.
*/

$modules = require __DIR__.'/modules.php';

arch('todo el código de la aplicación declara strict_types')
    ->expect('App')
    ->toUseStrictTypes();

arch('no quedan funciones de depuración')
    ->expect(['dd', 'dump', 'ddd', 'ray', 'var_dump', 'print_r', 'die', 'exit'])
    ->not->toBeUsed();

foreach ($modules as $module) {
    $base = "App\\Modules\\{$module}";

    arch("{$module}: Domain no depende de HTTP ni de facades")
        ->expect("{$base}\\Domain")
        ->not->toUse(['Illuminate\\Http', 'Symfony\\Component\\HttpFoundation', 'Illuminate\\Support\\Facades']);

    arch("{$module}: Domain no depende de las capas de afuera")
        ->expect("{$base}\\Domain")
        ->not->toUse(["{$base}\\Application", "{$base}\\Http", "{$base}\\Infrastructure"]);

    arch("{$module}: Application no depende de Http")
        ->expect("{$base}\\Application")
        ->not->toUse(["{$base}\\Http", 'Illuminate\\Http']);

    arch("{$module}: Infrastructure no depende de Http")
        ->expect("{$base}\\Infrastructure")
        ->not->toUse("{$base}\\Http");

    arch("{$module}: Contracts no exponen modelos Eloquent")
        ->expect("{$base}\\Contracts")
        ->not->toUse('Illuminate\\Database\\Eloquent');
}
