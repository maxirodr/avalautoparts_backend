<?php

declare(strict_types=1);

namespace App\Shared\Mail;

use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;

/**
 * Base obligatoria de todo Mailable del sistema: sale siempre por la cola de mail,
 * con el limitador "mail" (config mail.queue.per_second, 1/s por defecto).
 * El remitente (noreply) y el reply-to salen de config/mail.php.
 */
abstract class QueuedMailable extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public const string RATE_LIMITER = 'mail';

    public int $maxExceptions;

    public function __construct()
    {
        $this->onQueue((string) config('mail.queue.name'));
        $this->maxExceptions = (int) config('mail.queue.max_exceptions');
    }

    /**
     * El limitador re-encola el job sin contarlo como falla; por eso el corte es por tiempo y no por intentos.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addMinutes((int) config('mail.queue.retry_for_minutes'));
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new RateLimited(self::RATE_LIMITER)];
    }
}
