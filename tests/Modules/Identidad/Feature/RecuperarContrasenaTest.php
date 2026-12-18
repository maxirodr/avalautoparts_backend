<?php

declare(strict_types=1);

use App\Modules\Identidad\Infrastructure\Mail\RecuperarContrasenaMail;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    sembrarBase();
    Mail::fake();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
});

it('manda el enlace solo por correo y por la cola de mail', function (): void {
    usuarioConRolInicial('Vendedor', ['email' => 'olvidadiza@e2e.test']);

    $this->postJson('/api/v1/identidad/contrasena/olvido', ['email' => 'olvidadiza@e2e.test'])->assertOk();

    Mail::assertQueued(RecuperarContrasenaMail::class, function (RecuperarContrasenaMail $mail): bool {
        return $mail->hasTo('olvidadiza@e2e.test')
            && $mail->queue === 'mail'
            && str_starts_with($mail->enlace(), config('app.frontend_url').'/recuperar-contrasena?token=');
    });
});

it('responde lo mismo exista o no el correo: no se enumeran usuarios', function (): void {
    usuarioConRolInicial('Vendedor', ['email' => 'existe@e2e.test']);

    $existe = $this->postJson('/api/v1/identidad/contrasena/olvido', ['email' => 'existe@e2e.test'])->json();
    $noExiste = $this->postJson('/api/v1/identidad/contrasena/olvido', ['email' => 'no-existe@e2e.test'])->json();

    expect($noExiste)->toBe($existe);
    Mail::assertQueuedCount(1);
});

it('elige la contraseña nueva con el enlace y entra con ella', function (): void {
    usuarioConRolInicial('Vendedor', ['usuario' => 'renovada', 'email' => 'renovada@e2e.test', 'password' => 'clave-vieja-123']);
    $this->postJson('/api/v1/identidad/contrasena/olvido', ['email' => 'renovada@e2e.test']);

    $token = null;
    Mail::assertQueued(RecuperarContrasenaMail::class, function (RecuperarContrasenaMail $mail) use (&$token): bool {
        $token = $mail->token;

        return true;
    });

    $this->postJson('/api/v1/identidad/contrasena/restablecer', [
        'email' => 'renovada@e2e.test', 'token' => $token,
        'password' => 'clave-nueva-456', 'password_confirmation' => 'clave-nueva-456',
    ])->assertOk();

    $this->postJson('/api/v1/identidad/login', ['usuario' => 'renovada', 'password' => 'clave-nueva-456', 'sucursal' => ubicacion('Centro')->uuid])->assertOk();

    $this->postJson('/api/v1/identidad/contrasena/restablecer', [
        'email' => 'renovada@e2e.test', 'token' => $token,
        'password' => 'otra-clave-789', 'password_confirmation' => 'otra-clave-789',
    ])->assertUnprocessable()->assertJsonPath('errors.regla', 'enlace_invalido');
});

it('exige una contraseña de al menos 10 caracteres', function (): void {
    $this->postJson('/api/v1/identidad/contrasena/restablecer', [
        'email' => 'x@e2e.test', 'token' => 'token', 'password' => 'corta', 'password_confirmation' => 'corta',
    ])->assertUnprocessable()->assertJsonPath('errors.password.0', 'La contraseña tiene que tener al menos 10 caracteres.');
});

it('frena los pedidos repetidos del mismo correo', function (): void {
    foreach (range(1, 3) as $i) {
        $this->postJson('/api/v1/identidad/contrasena/olvido', ['email' => 'repetido@e2e.test'])->assertOk();
    }

    $this->postJson('/api/v1/identidad/contrasena/olvido', ['email' => 'repetido@e2e.test'])->assertStatus(429);
});
