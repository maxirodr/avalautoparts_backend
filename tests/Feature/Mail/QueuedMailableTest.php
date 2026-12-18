<?php

declare(strict_types=1);

use App\Shared\Mail\QueuedMailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;

function fakeMailable(): QueuedMailable
{
    return new class extends QueuedMailable
    {
        public function content(): Content
        {
            return new Content(htmlString: '<p>prueba</p>');
        }
    };
}

it('encola todo mail en la cola de mail, nunca lo manda en línea', function (): void {
    Queue::fake();

    Mail::to('destinatario@example.test')->send(fakeMailable());

    Queue::assertPushedOn('mail', SendQueuedMailable::class);
});

it('pasa el job del mail por el limitador "mail"', function (): void {
    $middleware = fakeMailable()->middleware();

    expect($middleware)->toHaveCount(1)
        ->and($middleware[0])->toBeInstanceOf(RateLimited::class);
});

it('limita la cola de mail a 1 envío por segundo', function (): void {
    $limits = RateLimiter::limiter('mail')(new stdClass);

    expect($limits->maxAttempts)->toBe(1)
        ->and($limits->decaySeconds)->toBe(1);
});

it('corta los reintentos por tiempo, porque el limitador re-encola sin contar fallas', function (): void {
    config(['mail.queue.retry_for_minutes' => 60]);
    $this->freezeTime();

    expect(fakeMailable()->retryUntil()->getTimestamp())->toBe(now()->addMinutes(60)->getTimestamp());
});

it('usa reply-to configurable además del remitente noreply', function (): void {
    expect(config('mail.reply_to'))->toHaveKeys(['address', 'name']);
});
