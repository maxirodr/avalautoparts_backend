<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Mail;

use App\Modules\Casos\Contracts\PapelesDelTramite;
use App\Modules\Tramites\Application\Services\ResultadoDelReiterativo;
use App\Modules\Tramites\Domain\Models\ReenvioTramite;
use App\Shared\Mail\QueuedMailable;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\SentMessage;
use Throwable;

/**
 * El reiterativo que se le manda al registro (§6.3), con la planilla firmada que se eligió al confirmar. Justo antes de
 * salir vuelve a mirar el trámite: si mientras tanto se aprobó o el caso se anuló, no sale.
 */
final class ReiterativoMail extends QueuedMailable
{
    public function __construct(
        public readonly int $reenvioId,
        public readonly string $asunto,
        public readonly string $cuerpo,
    ) {
        parent::__construct();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->asunto);
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>'.nl2br(e(trim($this->cuerpo))).'</p>');
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        $reenvio = ReenvioTramite::query()->with('tramite')->findOrFail($this->reenvioId);
        $papel = app(PapelesDelTramite::class)->contenido($reenvio->tramite->caso_id, (int) $reenvio->documento_caso_id);

        return [Attachment::fromData(static fn (): string => $papel->contenido, $papel->nombre)->withMime($papel->mime)];
    }

    /** @param  MailFactory|Mailer  $mailer */
    public function send($mailer): ?SentMessage
    {
        $resultado = app(ResultadoDelReiterativo::class);
        if (! $resultado->puedeSalir($this->reenvioId)) {
            return null;
        }

        $enviado = parent::send($mailer);
        $resultado->salio($this->reenvioId);

        return $enviado;
    }

    public function failed(Throwable $e): void
    {
        app(ResultadoDelReiterativo::class)->fallo($this->reenvioId, $e->getMessage());
    }
}
