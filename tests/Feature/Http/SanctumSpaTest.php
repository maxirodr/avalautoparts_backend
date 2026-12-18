<?php

declare(strict_types=1);

it('entrega la cookie CSRF al SPA y permite credenciales desde su origen', function (): void {
    $this->withHeaders(['Origin' => 'http://localhost:5173'])
        ->get('/sanctum/csrf-cookie')
        ->assertNoContent()
        ->assertCookie('XSRF-TOKEN')
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173')
        ->assertHeader('Access-Control-Allow-Credentials', 'true');
});

it('no autoriza por CORS a un origen desconocido', function (): void {
    $response = $this->withHeaders(['Origin' => 'https://otro-sitio.example'])->get('/sanctum/csrf-cookie');

    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBe('https://otro-sitio.example')
        ->not->toBe('*');
});

it('trata al front local como dominio stateful', function (): void {
    expect(config('sanctum.stateful'))->toContain('localhost:5173');
});
