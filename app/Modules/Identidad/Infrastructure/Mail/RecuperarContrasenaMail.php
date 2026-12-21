<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure\Mail;

use App\Shared\Mail\QueuedMailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Enlace de un solo uso para elegir una contraseña nueva (§4, seguridad §1: vence a los 60 minutos).
 * Con `bienvenida`, es el del alta: la persona elige su primera contraseña (DH-23).
 */
final class RecuperarContrasenaMail extends QueuedMailable
{
    public function __construct(
        public readonly string $nombre,
        public readonly string $email,
        #[\SensitiveParameter] public readonly string $token,
        public readonly bool $bienvenida = false,
    ) {
        parent::__construct();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->bienvenida ? 'Tu acceso a Aval · Sistema' : 'Recuperar la contraseña de Aval · Sistema');
    }

    public function content(): Content
    {
        $minutos = (int) config('auth.passwords.users.expire');
        $enlace = '<p><a href="'.e($this->enlace()).'">Elegir una contraseña nueva</a></p>';

        $cuerpo = $this->bienvenida
            ? [
                '<p>Te dieron de alta en el sistema de Aval. Para entrar, elegí tu contraseña con este enlace:</p>',
                $enlace,
                "<p>El enlace sirve una sola vez y vence en {$minutos} minutos. Si venció, en la pantalla de entrar tocá «¿Te olvidaste la contraseña?» y te llega otro.</p>",
            ]
            : [
                '<p>Pediste elegir una contraseña nueva para entrar al sistema. Hacé clic en el enlace:</p>',
                $enlace,
                "<p>El enlace sirve una sola vez y vence en {$minutos} minutos. Si no lo pediste, ignorá este correo: tu contraseña sigue igual.</p>",
            ];

        return new Content(htmlString: implode("\n", ['<p>Hola, '.e($this->nombre).':</p>', ...$cuerpo]));
    }

    public function enlace(): string
    {
        $base = rtrim((string) config('app.frontend_url'), '/');

        return $base.'/recuperar-contrasena?'.http_build_query(['token' => $this->token, 'email' => $this->email]);
    }
}
