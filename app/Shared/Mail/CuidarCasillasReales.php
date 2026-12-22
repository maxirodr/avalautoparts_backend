<?php

declare(strict_types=1);

namespace App\Shared\Mail;

use Illuminate\Mail\Events\MessageSending;

/**
 * Fuera de producción ningún correo llega a una casilla real, aunque el entorno quede con el mailer de verdad por error:
 * solo sale por `log` o `array`, o a las casillas de `mail.casillas_de_prueba`. Corta el envío con una excepción para que
 * quede como fallido y no como enviado.
 */
final class CuidarCasillasReales
{
    private const array NO_SALEN = ['log', 'array'];

    public function handle(MessageSending $evento): void
    {
        $mailer = $evento->data['mailer'] ?? config('mail.default');

        if (app()->environment('production') || in_array(config("mail.mailers.{$mailer}.transport"), self::NO_SALEN, true)) {
            return;
        }

        /** @var list<string> $permitidas */
        $permitidas = config('mail.casillas_de_prueba');
        $mensaje = $evento->message;
        foreach ([...$mensaje->getTo(), ...$mensaje->getCc(), ...$mensaje->getBcc()] as $casilla) {
            if (! in_array(mb_strtolower($casilla->getAddress()), $permitidas, true)) {
                throw CasillaRealFueraDeProduccion::create();
            }
        }
    }
}
