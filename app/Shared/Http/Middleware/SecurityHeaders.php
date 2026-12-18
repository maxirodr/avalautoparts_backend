<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quita las cabeceras que delatan el stack y agrega las de seguridad básicas.
 * Es middleware global: también corre sobre las respuestas de error renderizadas.
 */
final class SecurityHeaders
{
    private const array LEAKING_HEADERS = ['X-Powered-By', 'Server'];

    private const array SECURITY_HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'no-referrer',
    ];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::LEAKING_HEADERS as $header) {
            $response->headers->remove($header);
            // PHP agrega X-Powered-By a nivel SAPI (expose_php): hay que sacarlo de la cola nativa.
            if (! headers_sent()) {
                header_remove($header);
            }
        }

        foreach (self::SECURITY_HEADERS as $header => $value) {
            $response->headers->set($header, $value);
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.config('security.hsts_max_age'));
        }

        return $response;
    }
}
