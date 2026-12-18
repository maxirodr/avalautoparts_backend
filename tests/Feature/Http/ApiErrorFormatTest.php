<?php

declare(strict_types=1);

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/** Rutas de prueba montadas como las de un módulo: /api/v1 + grupo api. */
function mountTestRoute(string $uri, Closure $action, string $method = 'get'): void
{
    Route::prefix('api/v1')->middleware('api')->{$method}($uri, $action);
}

it('devuelve 404 JSON con el formato { data, message, errors } en una ruta inexistente', function (): void {
    $this->getJson('/api/v1/no-existe')
        ->assertNotFound()
        ->assertExactJson(['data' => null, 'message' => 'Recurso no encontrado.', 'errors' => null]);
});

it('devuelve 404 JSON aunque el cliente no pida JSON', function (): void {
    $this->get('/api/v1/no-existe')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonPath('message', 'Recurso no encontrado.');
});

it('devuelve 422 con los errores por campo', function (): void {
    mountTestRoute('_test/validacion', function (Request $request): void {
        $request->validate(['nombre' => ['required']]);
    }, 'post');

    $this->postJson('/api/v1/_test/validacion', [])
        ->assertUnprocessable()
        ->assertJsonPath('data', null)
        ->assertJsonStructure(['data', 'message', 'errors' => ['nombre']]);
});

it('devuelve 401 sin sesión', function (): void {
    mountTestRoute('_test/privado', fn () => throw new AuthenticationException);

    $this->getJson('/api/v1/_test/privado')
        ->assertUnauthorized()
        ->assertExactJson(['data' => null, 'message' => 'No autenticado.', 'errors' => null]);
});

it('devuelve 403 conservando el motivo de la denegación', function (): void {
    mountTestRoute('_test/prohibido', fn () => throw new AuthorizationException('Sin permiso para ver precios.'));

    $this->getJson('/api/v1/_test/prohibido')
        ->assertForbidden()
        ->assertExactJson(['data' => null, 'message' => 'Sin permiso para ver precios.', 'errors' => null]);
});

it('devuelve 405 JSON con el método equivocado', function (): void {
    mountTestRoute('_test/solo-get', fn (): string => 'ok');

    $this->deleteJson('/api/v1/_test/solo-get')
        ->assertMethodNotAllowed()
        ->assertJsonPath('message', 'Método no permitido.');
});

it('devuelve 500 genérico sin mensaje interno ni traza fuera de local', function (): void {
    mountTestRoute('_test/roto', fn () => throw new RuntimeException('detalle interno con datos sensibles'));

    $response = $this->getJson('/api/v1/_test/roto');

    $response->assertStatus(500)
        ->assertExactJson(['data' => null, 'message' => 'Error interno del servidor.', 'errors' => null]);
    expect($response->getContent())->not->toContain('detalle interno')->not->toContain('trace');
});

it('en local con debug muestra el detalle del 500 para depurar, sin la traza', function (): void {
    config(['app.debug' => true]);
    app()->detectEnvironment(fn (): string => 'local');
    mountTestRoute('_test/roto-local', fn () => throw new RuntimeException('detalle para el dev'));

    $this->getJson('/api/v1/_test/roto-local')
        ->assertStatus(500)
        ->assertJsonPath('debug.message', 'detalle para el dev')
        ->assertJsonMissingPath('debug.trace');
});

it('aplica throttle al grupo api y responde 429 con el formato', function (): void {
    config(['api.rate_limit_per_minute' => 1]);
    mountTestRoute('_test/limitado', fn (): string => 'ok');

    $this->getJson('/api/v1/_test/limitado')->assertOk();
    $this->getJson('/api/v1/_test/limitado')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJsonPath('message', 'Demasiados intentos. Esperá un momento.');
});

it('manda los mensajes en español sin escapar las tildes', function (): void {
    $response = $this->deleteJson('/');

    expect($response->getContent())->toContain('Método no permitido.');
});
