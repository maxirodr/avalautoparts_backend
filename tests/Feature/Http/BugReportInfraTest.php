<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

const ERRORS_TEST_TOKEN = 'token-de-prueba-0000000000000000000000000000000000000000000000000';

beforeEach(function (): void {
    config(['app.errors_token' => ERRORS_TEST_TOKEN]);
    Cache::flush();
    File::delete(File::glob(storage_path('logs/errors-*.log')));
});

afterEach(function (): void {
    File::delete(File::glob(storage_path('logs/errors-*.log')));
});

it('responde /api/health con los servicios y 200 cuando todo anda', function (): void {
    $this->getJson('/api/health')
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('services.database', true)
        ->assertJsonPath('services.cache', true);
});

it('rechaza /api/errors sin token o con token incorrecto', function (): void {
    $this->getJson('/api/errors')->assertUnauthorized();
    $this->getJson('/api/errors?token=otro')->assertUnauthorized();
});

it('banea la IP después de 10 intentos fallidos', function (): void {
    foreach (range(1, 10) as $attempt) {
        $this->getJson('/api/errors?token=malo')->assertUnauthorized();
    }

    $this->getJson('/api/errors?token=malo')->assertForbidden()->assertExactJson(['error' => 'Banned']);
    $this->getJson('/api/errors?token='.ERRORS_TEST_TOKEN)->assertForbidden();
});

it('devuelve 404 con las fechas disponibles cuando no hay log del día pedido', function (): void {
    $this->withToken(ERRORS_TEST_TOKEN)->getJson('/api/errors?date=2020-01-01')
        ->assertNotFound()
        ->assertJsonPath('available_dates', []);
});

it('registra un error de servidor en el canal errors y lo sirve parseado', function (): void {
    Route::post('/api/v1/_test/explota', function (): never {
        throw new RuntimeException('se rompió el cálculo de la seña');
    })->middleware('api');

    $this->postJson('/api/v1/_test/explota', ['observacion' => 'ok'])->assertStatus(500);

    $this->withToken(ERRORS_TEST_TOKEN)->getJson('/api/errors')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('errors.0.level', 'ERROR')
        ->assertJsonPath('errors.0.exception_class', RuntimeException::class)
        ->assertJsonPath('errors.0.message', 'se rompió el cálculo de la seña')
        ->assertJsonPath('errors.0.input.observacion', 'ok');
});

it('nunca escribe en el log datos personales, fiscales ni secretos del input', function (): void {
    Route::post('/api/v1/_test/explota', function (): never {
        throw new RuntimeException('falla con datos sensibles');
    })->middleware('api');

    $this->postJson('/api/v1/_test/explota', [
        'cuit' => '20-00000000-1',
        'cliente' => ['telefono' => '0000-000000', 'nombre' => 'Cliente Ficticio'],
        'password' => 'secreto',
        'dominio' => 'ZZ999ZZ',
    ])->assertStatus(500);

    $log = File::get(File::glob(storage_path('logs/errors-*.log'))[0]);
    expect($log)
        ->not->toContain('20-00000000-1')
        ->not->toContain('0000-000000')
        ->not->toContain('secreto')
        ->not->toContain('ZZ999ZZ')
        ->toContain('Cliente Ficticio');
});

it('no registra errores del cliente (404) en el canal errors', function (): void {
    $this->getJson('/api/v1/no-existe')->assertNotFound();

    expect(File::glob(storage_path('logs/errors-*.log')))->toBe([]);
});

it('filtra por texto con search y acepta date=all', function (): void {
    Route::get('/api/v1/_test/uno', fn (): never => throw new LogicException('falla alfa'))->middleware('api');
    Route::get('/api/v1/_test/dos', fn (): never => throw new LogicException('falla beta'))->middleware('api');
    $this->getJson('/api/v1/_test/uno');
    $this->getJson('/api/v1/_test/dos');

    $this->withToken(ERRORS_TEST_TOKEN)->getJson('/api/errors?date=all&search=beta')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('errors.0.message', 'falla beta')
        ->assertJsonCount(1, 'dates_included');
});
