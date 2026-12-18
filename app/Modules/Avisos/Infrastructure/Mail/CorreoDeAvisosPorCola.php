<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Infrastructure\Mail;

use App\Modules\Avisos\Domain\Models\AvisoDestinatario;
use App\Modules\Avisos\Domain\Ports\CorreoDeAvisos;
use Illuminate\Support\Facades\Mail;

/** Por la cola `mail` y recién después del commit: si la operación se deshace, no sale ningún correo. */
final class CorreoDeAvisosPorCola implements CorreoDeAvisos
{
    public function encolar(int $destinatarioId): void
    {
        $destinatario = AvisoDestinatario::query()->with('aviso')->findOrFail($destinatarioId);

        $mail = new AvisoMail($destinatarioId, $destinatario->aviso->titulo, $destinatario->aviso->cuerpo, $destinatario->user_id !== null);

        Mail::to((string) $destinatario->email)->queue($mail->afterCommit());
    }
}
