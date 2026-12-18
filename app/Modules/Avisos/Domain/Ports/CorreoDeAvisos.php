<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Domain\Ports;

/** Encola el correo de un destinatario ya registrado. Nunca envía en el momento: la operación no espera al correo. */
interface CorreoDeAvisos
{
    public function encolar(int $destinatarioId): void;
}
