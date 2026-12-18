<?php

declare(strict_types=1);

it('responde {"status":"ok"} en la raíz y nada más', function (): void {
    $this->getJson('/')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

it('no publica la página de salud por defecto del framework en /up', function (): void {
    $this->getJson('/up')->assertNotFound();
});

it('no expone rutas públicas de paquetes que no se usan', function (string $uri): void {
    $this->post($uri)->assertNotFound();
})->with(['webhook de Resend' => '/resend/webhook']);

it('no sirve archivos privados por URL directa', function (): void {
    $this->get('/storage/cualquier-archivo.jpg')->assertNotFound();
});
