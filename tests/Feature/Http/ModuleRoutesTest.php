<?php

declare(strict_types=1);

use Tests\Fixtures\Modules\Demo\Providers\DemoServiceProvider;

beforeEach(function (): void {
    app()->register(DemoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
});

it('monta las rutas del módulo bajo /api/v1 con el grupo api', function (): void {
    $route = app('router')->getRoutes()->getByName('demo.ping');

    expect($route?->uri())->toBe('api/v1/demo/ping')
        ->and($route?->middleware())->toContain('api');

    $this->getJson('/api/v1/demo/ping')->assertOk()->assertExactJson(['pong' => true]);
});

it('carga las migraciones propias del módulo', function (): void {
    $expected = base_path('tests/Fixtures/Modules/Demo/Database/Migrations');

    expect(array_map(realpath(...), app('migrator')->paths()))->toContain(realpath($expected));
});
