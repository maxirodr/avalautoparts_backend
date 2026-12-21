<?php

declare(strict_types=1);

namespace App\Shared\Logging;

use Illuminate\Http\Request;
use Throwable;

/**
 * Arma el contexto estructurado que se escribe en el canal "errors" (infra /bug-report).
 * El input pasa siempre por redact(): nunca se loguean datos personales, fiscales ni secretos.
 */
final class RequestLogContext
{
    private const REDACTED = '[redactado]';

    /**
     * @return array<string, mixed>
     */
    public static function forRequest(Request $request): array
    {
        $route = $request->route();
        $user = $request->user();

        return [
            'action' => $route !== null ? $route->getActionName() : 'unknown',
            'method' => $request->method(),
            'url' => $request->fullUrlWithoutQuery(self::queryRedactada($request)),
            'route_name' => $route?->getName(),
            'user_id' => $user?->getAuthIdentifier(),
            'ip' => $request->ip(),
            'input' => self::redact($request->except(['token'])),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function forException(Request $request, Throwable $exception): array
    {
        return [
            'exception_class' => $exception::class,
            ...self::forRequest($request),
            'user_agent' => $request->userAgent(),
            'referer' => $request->header('referer'),
            'file' => $exception->getFile().':'.$exception->getLine(),
            'trace_short' => self::shortTrace($exception),
        ];
    }

    /**
     * Una búsqueda por GET lleva el dato en la URL (una patente): lo sensible se saca también de ahí.
     *
     * @return list<string>
     */
    private static function queryRedactada(Request $request): array
    {
        $redactados = self::redact($request->query->all());

        return ['token', ...array_map(strval(...), array_keys(array_filter(
            $redactados,
            static fn (mixed $valor): bool => $valor === self::REDACTED,
        )))];
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @return array<array-key, mixed>
     */
    public static function redact(array $input): array
    {
        $redactedKeys = array_map(
            static fn (mixed $key): string => mb_strtolower((string) $key),
            (array) config('security.log_redacted_keys', []),
        );

        $result = [];
        foreach ($input as $key => $value) {
            if (in_array(mb_strtolower((string) $key), $redactedKeys, true)) {
                $result[$key] = self::REDACTED;

                continue;
            }
            $result[$key] = is_array($value) ? self::redact($value) : $value;
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private static function shortTrace(Throwable $exception): array
    {
        $frames = array_slice($exception->getTrace(), 0, 5);

        return array_map(
            static fn (array $frame): string => ($frame['class'] ?? '')
                .($frame['type'] ?? '')
                .$frame['function']
                .' ('.basename($frame['file'] ?? '').':'.($frame['line'] ?? '?').')',
            $frames,
        );
    }
}
