<?php

declare(strict_types=1);

it('no expone cabeceras que delaten el framework o el servidor', function (string $uri): void {
    $response = $this->get($uri);

    $response->assertHeaderMissing('X-Powered-By');
    $response->assertHeaderMissing('Server');
})->with(['raíz' => '/', 'ruta inexistente' => '/api/v1/no-existe']);

it('agrega las cabeceras de seguridad básicas, también en las respuestas de error', function (string $uri): void {
    $this->get($uri)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'no-referrer');
})->with(['raíz' => '/', 'ruta inexistente' => '/api/v1/no-existe']);

it('no manda HSTS por HTTP plano', function (): void {
    $this->get('/')->assertHeaderMissing('Strict-Transport-Security');
});

it('manda HSTS cuando la petición es HTTPS', function (): void {
    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
});

it('redirige a HTTPS cuando está forzado (producción)', function (): void {
    config(['security.force_https' => true]);

    $this->get('http://localhost/api/v1/algo?x=1')
        ->assertStatus(301)
        ->assertRedirect('https://localhost/api/v1/algo?x=1');
});

it('no usa un nombre de cookie de sesión que delate el framework', function (): void {
    expect(config('session.cookie'))->not->toContain('laravel');
});

it('también filtra y agrega cabeceras en el preflight de CORS, que corta antes de llegar a la ruta', function (): void {
    $this->withHeaders(['Origin' => 'http://localhost:5173', 'Access-Control-Request-Method' => 'POST'])
        ->options('/api/v1/algo')
        ->assertNoContent()
        ->assertHeaderMissing('X-Powered-By')
        ->assertHeader('X-Frame-Options', 'DENY');
});

it('también cubre la respuesta 503 del modo mantenimiento, con el formato de la API', function (): void {
    expect(config('app.maintenance.driver'))->toBe('array');
    $this->app->maintenanceMode()->activate([]);

    try {
        $this->getJson('/api/v1/algo')
            ->assertServiceUnavailable()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertExactJson(['data' => null, 'message' => 'Servicio no disponible.', 'errors' => null]);
    } finally {
        // En los tests el driver es "array" (phpunit.xml): no toca storage/framework/down, que comparten las corridas en
        // paralelo y el entorno local. Igual se apaga, para no dejarlo prendido en el resto de este proceso.
        $this->app->maintenanceMode()->deactivate();
    }
});
