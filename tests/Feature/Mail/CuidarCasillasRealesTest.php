<?php

declare(strict_types=1);

use App\Shared\Mail\CasillaRealFueraDeProduccion;
use App\Shared\Mail\CuidarCasillasReales;
use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Email;

beforeEach(function (): void {
    config(['mail.default' => 'resend', 'mail.casillas_de_prueba' => ['qa@example.com']]);
    $this->enviar = fn (Email $correo, string $mailer = 'resend') => (new CuidarCasillasReales)->handle(new MessageSending($correo, ['mailer' => $mailer]));
});

it('fuera de producción solo deja salir a las casillas de prueba, también en copia', function (): void {
    ($this->enviar)((new Email)->to('QA@example.com'));

    expect(fn () => ($this->enviar)((new Email)->to('real@example.com')))->toThrow(CasillaRealFueraDeProduccion::class)
        ->and(fn () => ($this->enviar)((new Email)->to('qa@example.com')->cc('real@example.com')))->toThrow(CasillaRealFueraDeProduccion::class)
        ->and(fn () => ($this->enviar)((new Email)->to('qa@example.com')->bcc('real@example.com')))->toThrow(CasillaRealFueraDeProduccion::class);
});

it('con log no sale nada, así que no corta', function (): void {
    ($this->enviar)((new Email)->to('real@example.com'), 'log');
})->throwsNoExceptions();

it('en producción sale a cualquiera', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    ($this->enviar)((new Email)->to('real@example.com'));
})->throwsNoExceptions();
