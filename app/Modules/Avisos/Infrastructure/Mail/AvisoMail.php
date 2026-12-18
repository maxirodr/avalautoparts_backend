<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Infrastructure\Mail;

use App\Modules\Avisos\Domain\Enums\EstadoDestinatario;
use App\Modules\Avisos\Domain\Models\AvisoDestinatario;
use App\Shared\Mail\QueuedMailable;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\SentMessage;
use Throwable;

/**
 * El correo de un aviso (a la persona que lo eligió o al tramitador). Al salir marca el envío como enviado;
 * si se agotan los reintentos, como fallido con el motivo. Un reintento de algo ya enviado no lo repite.
 */
final class AvisoMail extends QueuedMailable
{
    private const int ERROR_MAX = 255;

    public function __construct(
        public readonly int $destinatarioId,
        public readonly string $asunto,
        public readonly string $cuerpo,
        public readonly bool $esDeLaPersona,
    ) {
        parent::__construct();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->asunto);
    }

    public function content(): Content
    {
        $parrafos = array_map(
            fn (string $p): string => '<p>'.nl2br(e($p)).'</p>',
            array_values(array_filter(preg_split("/\R{2,}/", trim($this->cuerpo)) ?: [], fn (string $p): bool => trim($p) !== '')),
        );

        if ($this->esDeLaPersona) {
            $parrafos[] = '<p><small>Te llega porque elegiste recibir tus avisos también por correo. Lo podés cambiar en Mi cuenta.</small></p>';
        }

        return new Content(htmlString: implode("\n", $parrafos));
    }

    /** @param  MailFactory|Mailer  $mailer */
    public function send($mailer): ?SentMessage
    {
        $destinatario = AvisoDestinatario::query()->find($this->destinatarioId);
        if ($destinatario?->estado === EstadoDestinatario::Enviado) {
            return null;
        }

        $enviado = parent::send($mailer);

        $destinatario?->forceFill(['estado' => EstadoDestinatario::Enviado, 'enviado_at' => now(), 'error' => null])->save();

        return $enviado;
    }

    public function failed(Throwable $e): void
    {
        AvisoDestinatario::query()->whereKey($this->destinatarioId)->update([
            'estado' => EstadoDestinatario::Fallido,
            'error' => mb_substr($e->getMessage(), 0, self::ERROR_MAX),
        ]);
    }
}
