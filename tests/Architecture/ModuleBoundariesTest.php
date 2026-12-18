<?php

declare(strict_types=1);

/*
| Límites entre módulos (ADR-002 §2 y §5.1): de otro módulo solo se importan
| sus Contracts y sus Events. Si este test falla, el cambio rompe la arquitectura:
| no se "arregla" el test.
*/

$modules = require __DIR__.'/modules.php';

const PRIVATE_LAYERS = ['Domain', 'Application', 'Infrastructure', 'Http', 'Database', 'Providers'];

foreach ($modules as $module) {
    $foreignInternals = [];

    foreach (array_diff($modules, [$module]) as $other) {
        foreach (PRIVATE_LAYERS as $layer) {
            $foreignInternals[] = "App\\Modules\\{$other}\\{$layer}";
        }
    }

    arch("{$module} no usa internos de otros módulos (ni su Infrastructure): solo Contracts y Events")
        ->expect("App\\Modules\\{$module}")
        ->not->toUse($foreignInternals);
}
