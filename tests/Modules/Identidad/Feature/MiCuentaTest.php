<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->user = usuarioConRolInicial('Vendedor', ['usuario' => 'yo', 'password' => 'clave-actual-1']);
    $this->postJson('/api/v1/identidad/login', ['usuario' => 'yo', 'password' => 'clave-actual-1', 'sucursal' => ubicacion('Centro')->uuid])->assertOk();
});

it('cambia su contraseña si sabe la actual', function (): void {
    $this->putJson('/api/v1/identidad/mi-cuenta/contrasena', [
        'actual' => 'clave-actual-1', 'password' => 'clave-nueva-22', 'password_confirmation' => 'clave-nueva-22',
    ])->assertOk();

    expect(Hash::check('clave-nueva-22', $this->user->refresh()->password))->toBeTrue();
    $this->getJson('/api/v1/identidad/me')->assertOk();
});

it('no cambia la contraseña si la actual está mal', function (): void {
    $this->putJson('/api/v1/identidad/mi-cuenta/contrasena', [
        'actual' => 'no-es-esta-1', 'password' => 'clave-nueva-22', 'password_confirmation' => 'clave-nueva-22',
    ])->assertUnprocessable()->assertJsonPath('errors.regla', 'contrasena_actual_incorrecta');

    expect(Hash::check('clave-actual-1', $this->user->refresh()->password))->toBeTrue();
});

it('cierra la sesión en los otros equipos confirmando con su contraseña', function (): void {
    $this->postJson('/api/v1/identidad/mi-cuenta/cerrar-otras-sesiones', ['password' => 'mala-clave-1'])->assertUnprocessable();
    $this->postJson('/api/v1/identidad/mi-cuenta/cerrar-otras-sesiones', ['password' => 'clave-actual-1'])->assertOk();
    $this->getJson('/api/v1/identidad/me')->assertOk();
});
