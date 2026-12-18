<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use App\Shared\Logging\RequestLogContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Infra /bug-report: escribe cada error de servidor en el canal "errors" con contexto rico,
 * para que /api/errors lo sirva y /bug-report sync lo analice.
 * Los errores del cliente (401, 403, 404 y demás 4xx) no se registran; los de validación, como warning.
 */
final class ErrorLogReporter
{
    public function __invoke(Throwable $exception): ?bool
    {
        if ($this->isClientError($exception)) {
            return null;
        }

        $request = request();

        if ($exception instanceof ValidationException) {
            Log::channel('errors')->warning($exception->getMessage(), [
                'exception_class' => 'ValidationException',
                ...RequestLogContext::forRequest($request),
                'validation_errors' => $exception->errors(),
            ]);

            return false;
        }

        Log::channel('errors')->error(
            $exception->getMessage(),
            RequestLogContext::forException($request, $exception),
        );

        return false;
    }

    private function isClientError(Throwable $exception): bool
    {
        return $exception instanceof AuthenticationException
            || $exception instanceof AuthorizationException
            || ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500);
    }
}
